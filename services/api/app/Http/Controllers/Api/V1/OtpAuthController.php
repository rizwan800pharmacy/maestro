<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\OtpChallenge;
use App\Models\PlatformSetting;
use App\Models\SupplierProfile;
use App\Models\User;
use App\Services\AuthenticationPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OtpAuthController extends Controller
{
    public function request(Request $request, AuthenticationPolicy $policies): JsonResponse
    {
        $data = $request->validate(['purpose' => ['required', Rule::in(['continue', 'login', 'register'])], 'channel' => ['required', Rule::in(['email', 'phone'])], 'identifier' => ['required', 'string', 'max:255'], 'client' => ['sometimes', Rule::in(['web', 'mobile'])]]);
        $policy = $policies->for($data['client'] ?? 'web');
        $identifier = $this->normalize($data['channel'], $data['identifier']);
        $user = User::query()->where($data['channel'] === 'email' ? 'email' : 'phone', $identifier)->first();
        $hasExternalAccount = $user?->memberships()->whereHas('organization', fn ($query) => $query->whereIn('type', ['customer', 'supplier']))->exists() ?? false;
        $purpose = $data['purpose'] === 'continue' ? ($hasExternalAccount ? 'login' : 'register') : $data['purpose'];
        $action = $purpose === 'register' ? 'signup' : 'login';
        abort_unless($policy['otp_'.$action] ?? false, 403, 'OTP '.$action.' is disabled for this application.');
        abort_unless($policy['otp_'.$data['channel']] ?? false, 403, ucfirst($data['channel']).' OTP is disabled for this application.');
        if ($purpose === 'login') {
            abort_unless($hasExternalAccount, 422, 'No buyer or seller account was found for that contact.');
        } else {
            abort_if(User::query()->where($data['channel'] === 'email' ? 'email' : 'phone', $identifier)->exists(), 422, 'An account already exists for that contact.');
        }
        $recent = OtpChallenge::query()->where('identifier', $identifier)->where('created_at', '>', now()->subMinute())->count();
        abort_if($recent >= 2, 429, 'Please wait before requesting another code.');
        $code = (string) random_int(100000, 999999);
        $challenge = OtpChallenge::create(['purpose' => $purpose, 'channel' => $data['channel'], 'identifier' => $identifier, 'code_hash' => Hash::make($code), 'payload' => ['client' => $data['client'] ?? 'web'], 'expires_at' => now()->addMinutes(10)]);
        try {
            $this->deliver($challenge, $code);
        } catch (\Throwable $exception) {
            $challenge->delete();
            throw $exception;
        }

        return response()->json(['data' => ['challenge_id' => $challenge->id, 'channel' => $challenge->channel, 'masked_destination' => $this->mask($identifier), 'expires_in' => 600, 'development_code' => $this->demoMode() ? $code : null]], 201);
    }

    public function verify(Request $request): JsonResponse
    {
        $data = $request->validate(['challenge_id' => ['required', 'string'], 'code' => ['required', 'digits:6'], 'device_name' => ['sometimes', 'string', 'max:120']]);
        $challenge = OtpChallenge::query()->findOrFail($data['challenge_id']);
        if ($challenge->consumed_at || $challenge->expires_at->isPast() || $challenge->attempts >= 5) {
            throw ValidationException::withMessages(['code' => ['This verification code is no longer valid.']]);
        }
        $challenge->increment('attempts');
        if (! Hash::check($data['code'], $challenge->code_hash)) {
            throw ValidationException::withMessages(['code' => ['The verification code is incorrect.']]);
        }
        $challenge->update(['consumed_at' => now()]);
        if ($challenge->purpose === 'register') {
            return response()->json(['data' => ['registration_required' => true, 'challenge_id' => $challenge->id, 'verified_channel' => $challenge->channel, 'verified_identifier' => $challenge->identifier]]);
        }
        $user = User::query()->where($challenge->channel === 'email' ? 'email' : 'phone', $challenge->identifier)->firstOrFail();
        $organization = $user->memberships()->where('status', 'active')->whereHas('organization', fn ($query) => $query->whereIn('type', ['customer', 'supplier']))->with('organization')->firstOrFail()->organization;
        if ($challenge->channel === 'phone' && ! $this->demoMode() && ! $user->phone_verified_at) $user->update(['phone_verified_at' => now()]);

        return response()->json(['data' => ['user' => ['id' => $user->public_id, 'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone], 'organization' => ['id' => $organization->public_id, 'name' => $organization->name, 'type' => $organization->type], 'access_token' => $user->createToken($data['device_name'] ?? 'otp-client', ['account:read'])->plainTextToken, 'token_type' => 'Bearer']]);
    }

    public function completeRegistration(Request $request): JsonResponse
    {
        $data = $request->validate(['challenge_id' => ['required', 'string'], 'account_type' => ['required', Rule::in(['buyer', 'seller'])], 'name' => ['required', 'string', 'max:120'], 'company_name' => ['required', 'string', 'max:180'], 'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'], 'phone' => ['required', 'string', 'max:32', 'unique:users,phone'], 'country' => ['required', 'string', 'size:2'], 'city' => ['required', 'string', 'max:120'], 'trade_license_number' => ['nullable', 'string', 'max:100'], 'device_name' => ['sometimes', 'string', 'max:120']]);
        $email = $this->normalize('email', $data['email']);
        $phone = $this->normalize('phone', $data['phone']);
        [$user, $organization] = DB::transaction(function () use ($data, $email, $phone): array {
            $challenge = OtpChallenge::query()->lockForUpdate()->findOrFail($data['challenge_id']);
            abort_unless($challenge->purpose === 'register' && $challenge->consumed_at && ! ($challenge->payload['registration_completed'] ?? false), 422, 'This registration verification is not valid.');
            abort_if($challenge->expires_at->isPast(), 422, 'This registration verification has expired.');
            abort_unless(($challenge->channel === 'email' ? $email : $phone) === $challenge->identifier, 422, 'The verified contact cannot be changed.');
            $user = User::create(['name' => $data['name'], 'email' => $email, 'phone' => $phone, 'password' => str()->password(40), 'email_verified_at' => $challenge->channel === 'email' ? now() : null, 'phone_verified_at' => $challenge->channel === 'phone' ? now() : null, 'locale' => 'en', 'timezone' => 'Asia/Dubai', 'country' => strtoupper($data['country']), 'city' => $data['city']]);
            $isSeller = $data['account_type'] === 'seller';
            $organization = Organization::create(['name' => $data['company_name'], 'type' => $isSeller ? 'supplier' : 'customer', 'status' => $isSeller ? 'pending' : 'active']);
            $organization->memberships()->create(['user_id' => $user->id, 'status' => 'active', 'role_key' => $isSeller ? 'supplier_owner' : 'customer_owner']);
            if ($isSeller) {
                SupplierProfile::create(['organization_id' => $organization->id, 'contact_name' => $data['name'], 'contact_email' => $email, 'contact_phone' => $phone, 'trade_license_number' => $data['trade_license_number'] ?? null, 'onboarding_status' => 'pending_review']);
            }
            $challenge->update(['payload' => [...$challenge->payload, 'registration_completed' => true]]);

            return [$user, $organization];
        });

        return response()->json(['data' => ['user' => ['id' => $user->public_id, 'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'country' => $user->country, 'city' => $user->city], 'organization' => ['id' => $organization->public_id, 'name' => $organization->name, 'type' => $organization->type], 'access_token' => $user->createToken($data['device_name'] ?? 'otp-client', ['account:read'])->plainTextToken, 'token_type' => 'Bearer']], 201);
    }

    private function normalize(string $channel, string $identifier): string
    {
        if ($channel === 'email') {
            $identifier = strtolower(trim($identifier));
            abort_unless(filter_var($identifier, FILTER_VALIDATE_EMAIL), 422, 'Enter a valid email address.');

            return $identifier;
        }
        $phone = '+'.preg_replace('/\D+/', '', $identifier);
        abort_unless((bool) preg_match('/^\+[1-9]\d{7,14}$/', $phone), 422, 'Enter a mobile number with country code.');

        return $phone;
    }

    private function deliver(OtpChallenge $challenge, string $code): void
    {
        if ($this->demoMode()) {
            return;
        }

        $channels = PlatformSetting::query()->where('group', 'notifications')->where('key', 'channels')->first()?->value ?? [];
        if ($challenge->channel === 'email') {
            $email = PlatformSetting::query()->where('group', 'email')->where('key', 'configuration')->first()?->value ?? [];
            abort_unless(($channels['email'] ?? false) && ($email['enabled'] ?? false), 503, 'Email OTP delivery is not enabled. Enable demo mode or configure email delivery.');
            Mail::raw("Your LOGISTI verification code is {$code}. It expires in 10 minutes.", fn ($message) => $message->to($challenge->identifier)->subject('Your LOGISTI verification code'));

            return;
        }
        abort_unless($channels['sms'] ?? false, 503, 'SMS OTP delivery is not enabled. Enable demo mode or configure SMS delivery.');
        $providers = PlatformSetting::query()->where('group', 'notifications')->where('key', 'providers')->first()?->value ?? [];
        abort_unless(($providers['sms']['provider'] ?? null) === 'twilio', 503, 'Configure Twilio as the SMS provider before disabling demo mode.');
        $sid = config('services.twilio.sid');
        $token = config('services.twilio.token');
        $from = config('services.twilio.from');
        abort_unless($sid && $token && $from, 503, 'Twilio credentials are missing from the server environment.');
        Http::withBasicAuth($sid, $token)->asForm()->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", ['To' => $challenge->identifier, 'From' => $from, 'Body' => "Your LOGISTI verification code is {$code}. It expires in 10 minutes."])->throw();
    }

    private function demoMode(): bool
    {
        if (config('rental.secure_otp')) return false;
        $flags = PlatformSetting::query()->where('group', 'features')->where('key', 'flags')->first()?->value ?? [];

        return (bool) ($flags['demo_mode'] ?? true);
    }

    private function mask(string $value): string
    {
        if (str_contains($value, '@')) {
            [$name, $domain] = explode('@', $value, 2);

            return substr($name, 0, 2).str_repeat('*', max(2, strlen($name) - 2)).'@'.$domain;
        }

        return str_repeat('*', max(0, strlen($value) - 4)).substr($value, -4);
    }
}
