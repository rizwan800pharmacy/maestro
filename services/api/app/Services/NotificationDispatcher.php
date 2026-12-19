<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\CustomerRequirement;
use App\Models\InAppNotification;
use App\Models\NotificationDelivery;
use App\Models\NotificationRule;
use App\Models\NotificationTemplate;
use App\Models\PaymentIntent;
use App\Models\PlatformSetting;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;

class NotificationDispatcher
{
    public function dispatch(int $limit = 100): array
    {
        $events = DB::table('event_outbox')->whereNull('processed_at')->where('available_at', '<=', now())->orderBy('occurred_at')->limit($limit)->get();
        $processed = 0;
        $deliveries = 0;
        foreach ($events as $event) {
            $payload = (array) json_decode($event->payload, true);
            $rule = NotificationRule::query()->where('event_name', $event->event_name)->where('enabled', true)->first();
            foreach ($this->recipients($event->aggregate_type, $event->aggregate_id, $rule?->recipient_scope ?? 'customer') as $user) {
                $deliveries += $this->deliver($event, $payload, $user, $rule);
            }
            DB::table('event_outbox')->where('id', $event->id)->update(['processed_at' => now(), 'attempts' => DB::raw('attempts + 1')]);
            $processed++;
        }

        return compact('processed', 'deliveries');
    }

    private function recipients(string $type, string $id, string $scope): Collection
    {
        $record = match ($type) {
            'customer_requirement' => CustomerRequirement::query()->where('public_id', $id)->first(),
            'quotation' => Quotation::query()->where('public_id', $id)->first(),
            'booking' => Booking::query()->where('public_id', $id)->first(),
            'payment_intent' => PaymentIntent::query()->where('public_id', $id)->first()?->booking,
            default => null,
        };
        $customer = match ($type) { 'customer_requirement' => $record?->customer, 'quotation' => $record?->requirement?->customer, default => $record?->customer };
        $supplier = match ($type) { 'quotation' => $record?->supplier, 'booking', 'payment_intent' => $record?->supplier, default => null };
        $organizations = collect($scope === 'both' ? [$customer, $supplier] : [$scope === 'supplier' ? $supplier : $customer])->filter()->unique('id');

        return $organizations->flatMap(fn ($organization) => $organization->memberships()->with('user')->where('status', 'active')->get()->pluck('user'))->filter()->unique('id')->values();
    }

    private function deliver(object $event, array $payload, User $user, ?NotificationRule $rule): int
    {
        $enabledChannels = PlatformSetting::query()->where('group', 'notifications')->where('key', 'channels')->first()?->value ?? [];
        $email = PlatformSetting::query()->where('group', 'email')->where('key', 'configuration')->first()?->value ?? [];
        $providers = PlatformSetting::query()->where('group', 'notifications')->where('key', 'providers')->first()?->value ?? [];
        $demo = PlatformSetting::query()->where('group', 'features')->where('key', 'flags')->first()?->value['demo_mode'] ?? true;
        $channels = $rule?->channels ?? ['in_app', 'email'];
        $count = 0;
        if (in_array('in_app', $channels, true) && ($enabledChannels['in_app'] ?? false)) {
            $content = $this->content($rule?->template_key ?? $event->event_name, $event->event_name, 'in_app', $user->locale ?? 'en', $payload, $event->aggregate_id);
            $delivery = $this->delivery($event, $user, 'in_app', (string) $user->id, $content);
            if ($delivery->wasRecentlyCreated) {
                InAppNotification::create(['user_id' => $user->id, 'event_name' => $event->event_name, 'title' => $content['subject'], 'body' => $content['body'], 'deep_link' => $this->deepLink($event->aggregate_type), 'data' => $payload]);
                $delivery->update(['status' => 'delivered', 'provider' => 'database', 'sent_at' => now(), 'delivered_at' => now()]);
                $count++;
            }
        }
        if (in_array('email', $channels, true) && ($enabledChannels['email'] ?? false) && ($email['enabled'] ?? false) && $user->email) {
            $content = $this->content($rule?->template_key ?? $event->event_name, $event->event_name, 'email', $user->locale ?? 'en', $payload, $event->aggregate_id);
            $delivery = $this->delivery($event, $user, 'email', $user->email, $content);
            if ($delivery->wasRecentlyCreated) {
                try {
                    Mail::raw($content['body'], fn ($message) => $message->to($user->email)->subject($content['subject']));
                    $delivery->update(['status' => 'sent', 'provider' => $email['provider'] ?? config('mail.default'), 'sent_at' => now()]);
                } catch (\Throwable $exception) {
                    $delivery->update(['status' => 'failed', 'content_snapshot' => [...$content, 'error' => $exception->getMessage()]]);
                }
                $count++;
            }
        }
        foreach (array_intersect($channels, ['sms', 'whatsapp', 'push']) as $channel) {
            if (! ($enabledChannels[$channel] ?? false)) continue;
            $recipients = $channel === 'push'
                ? $user->deviceInstallations()->whereNull('revoked_at')->pluck('push_token')
                : collect([$user->phone])->filter();
            foreach ($recipients as $recipient) {
                $content = $this->content($rule?->template_key ?? $event->event_name, $event->event_name, $channel, $user->locale ?? 'en', $payload, $event->aggregate_id);
                $delivery = $this->delivery($event, $user, $channel, $recipient, $content);
                if (! $delivery->wasRecentlyCreated) continue;
                try {
                    if ($demo) {
                        $delivery->update(['status' => 'delivered', 'provider' => 'demo', 'sent_at' => now(), 'delivered_at' => now()]);
                    } else {
                        $providerReference = $this->sendExternal($channel, $recipient, $content, $providers[$channel] ?? []);
                        $delivery->update(['status' => 'sent', 'provider' => $providers[$channel]['provider'] ?? $channel, 'provider_reference' => $providerReference, 'sent_at' => now()]);
                    }
                } catch (\Throwable $exception) {
                    $delivery->update(['status' => 'failed', 'content_snapshot' => [...$content, 'error' => $exception->getMessage()]]);
                }
                $count++;
            }
        }

        return $count;
    }

    private function delivery(object $event, User $user, string $channel, string $recipient, array $content): NotificationDelivery
    {
        return NotificationDelivery::firstOrCreate(
            ['deduplication_key' => "{$event->id}:{$channel}:{$user->id}"],
            ['user_id' => $user->id, 'event_name' => $event->event_name, 'channel' => $channel, 'recipient' => $recipient, 'status' => 'pending', 'content_snapshot' => $content, 'scheduled_at' => now()]
        );
    }

    private function content(string $templateKey, string $eventName, string $channel, string $locale, array $payload, string $reference): array
    {
        $template = NotificationTemplate::query()->whereIn('key', [$templateKey, $eventName, 'transactional.default'])->where('channel', $channel)->where('locale', $locale)->where('status', 'published')->orderByRaw('CASE WHEN key = ? THEN 0 WHEN key = ? THEN 1 ELSE 2 END', [$templateKey, $eventName])->latest('version')->first();
        $values = ['event_name' => str_replace('.', ' ', $eventName), 'reference' => $payload['reference'] ?? $reference, 'status' => $payload['status'] ?? $payload['to'] ?? 'updated'];
        $render = fn (?string $text) => preg_replace_callback('/{{\s*([a-zA-Z0-9_]+)\s*}}/', fn ($match) => (string) ($values[$match[1]] ?? ''), $text ?? '') ?? '';

        return ['subject' => $render($template?->subject) ?: 'LOGISTI update', 'body' => $render($template?->body) ?: "There is a new update for {$reference}.", 'template_id' => $template?->id];
    }

    private function sendExternal(string $channel, string $recipient, array $content, array $provider): ?string
    {
        if ($channel === 'sms') {
            $sid = env('TWILIO_ACCOUNT_SID'); $token = env('TWILIO_AUTH_TOKEN'); $from = env('TWILIO_FROM_NUMBER');
            abort_unless(($provider['provider'] ?? null) === 'twilio' && $sid && $token && $from, 503, 'Twilio SMS is not fully configured.');
            return (string) Http::withBasicAuth($sid, $token)->asForm()->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", ['From' => $from, 'To' => $recipient, 'Body' => $content['body']])->throw()->json('sid');
        }
        if ($channel === 'whatsapp') {
            $token = env('WHATSAPP_ACCESS_TOKEN'); $phoneId = env('WHATSAPP_PHONE_NUMBER_ID');
            abort_unless(($provider['provider'] ?? null) === 'meta_cloud' && $token && $phoneId, 503, 'WhatsApp Cloud API is not fully configured.');
            return (string) Http::withToken($token)->post("https://graph.facebook.com/v21.0/{$phoneId}/messages", ['messaging_product' => 'whatsapp', 'to' => ltrim($recipient, '+'), 'type' => 'text', 'text' => ['body' => $content['body']]])->throw()->json('messages.0.id');
        }
        abort_unless($channel === 'push', 422);
        $response = Http::post('https://exp.host/--/api/v2/push/send', ['to' => $recipient, 'title' => $content['subject'], 'body' => $content['body'], 'sound' => 'default'])->throw();
        return (string) ($response->json('data.id') ?? 'expo-accepted');
    }

    private function deepLink(string $type): ?string
    {
        return match ($type) {
            'booking' => '/account?section=bookings', 'quotation' => '/account?section=quotations', 'payment_intent' => '/account?section=payments', 'customer_requirement' => '/account?section=requirements', default => null
        };
    }
}
