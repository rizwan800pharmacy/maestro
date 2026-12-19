<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Message;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Carbon;
use App\Services\Tenancy\TenantWhatsAppConfig;

class SendWaTextJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $messageId) {}



	
	/*
    public function handle(): void
    {
        $msg = Message::with('conversation.contact')->findOrFail($this->messageId);
        $to  = $msg->conversation->contact->phone_e164 ?? $msg->conversation->contact->wa_id;

        $endpoint = 'https://graph.facebook.com/v20.0/'.config('services.whatsapp.phone_number_id').'/messages';
        $payload  = [
            'messaging_product' => 'whatsapp',
            'to'   => $to,
            'type' => 'text',
            'text' => ['body' => $msg->body],
        ];

        $res = Http::withToken(config('services.whatsapp.access_token'))
            ->acceptJson()->post($endpoint, $payload);

        if ($res->successful()) {
            $wamid = data_get($res->json(), 'messages.0.id');
            $msg->update([
                'wamid'       => $wamid,
                'send_status' => 'sent',
                'sent_at'     => Carbon::now('UTC'),
            ]);
        } else {
            $msg->update([
                'send_status'   => 'failed',
                'error_code'    => $res->json('error.code'),
                'error_message' => $res->json('error.message'),
            ]);
            $this->fail(new \RuntimeException('WA send failed: '.$res->body()));
        }
    }
    */
public function handle(TenantWhatsAppConfig $tenantWhatsAppConfig): void
{
    $msg = Message::with('conversation.contact')->findOrFail($this->messageId);

    $to = $msg->conversation->contact->phone_e164
        ?? $msg->conversation->contact->wa_id;

    if (!$to) {
        $this->fail(new \RuntimeException('No recipient number resolved'));
        return;
    }

    // If this message should be a "reply", we stored the target wamid in metadata
    $replyTo = data_get($msg->metadata, 'reply_to_wamid');

    $waConfig = $tenantWhatsAppConfig->forTenantId((int) $msg->tenant_id);

    $endpoint = 'https://graph.facebook.com/v21.0/'  // v21+ recommended
        . ($waConfig['phone_number_id'] ?? '')
        . '/messages';

    $payload = [
        'messaging_product' => 'whatsapp',
        'to'   => $to,
        'type' => 'text',
        'text' => ['body' => $msg->body],
    ];

    // 👇 Add reply context only when a target exists
    if (!empty($replyTo)) {
        $payload['context'] = ['message_id' => $replyTo];
    }

    // If you already rotate tokens via cache, you can swap this to your service->accessToken()
    $res = \Illuminate\Support\Facades\Http::withToken($waConfig['access_token'] ?? '')
        ->acceptJson()
        ->post($endpoint, $payload);

    if ($res->successful()) {
        $wamid = data_get($res->json(), 'messages.0.id');
        $whatsappTimestamp = data_get($res->json(), 'messages.0.timestamp');
    	// Convert WhatsApp Unix timestamp to Dubai timezone
        $timestampValue = null;
        if ($whatsappTimestamp) {
            $timestampValue = \Illuminate\Support\Carbon::createFromTimestamp((int) $whatsappTimestamp, 'Asia/Dubai');
        }
        
        $msg->update([
            'wamid'       => $wamid,
            'send_status' => 'sent',
            'sent_at'     => now(),
            'whatsapp_timestamp' => $timestampValue,
        ]);
    // Update conversation last_message_at with WhatsApp timestamp
        $msg->conversation->update([
            'last_message_at' => $timestampValue ?? \Carbon\Carbon::now('Asia/Dubai'),
			'last_agent_reply_at' => $timestampValue ?? \Carbon\Carbon::now('Asia/Dubai'),
        ]);

    } else {
        $msg->update([
            'send_status'   => 'failed',
            'error_code'    => $res->json('error.code'),
            'error_message' => $res->json('error.message') ?: $res->body(),
        ]);
        $this->fail(new \RuntimeException('WA send failed: '.$res->body()));
    }
}


}
