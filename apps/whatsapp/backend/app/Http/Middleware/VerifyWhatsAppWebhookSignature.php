<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\Tenancy\TenantWhatsAppConfig;

class VerifyWhatsAppWebhookSignature
{
    public function __construct(
        private readonly TenantWhatsAppConfig $tenantWhatsAppConfig
    ) {
    }

    public function handle(Request $request, Closure $next)
    {
        $signature = (string) $request->header('X-Hub-Signature-256', '');
        $payload = json_decode($request->getContent(), true) ?: [];
        $phoneNumberId = (string) data_get($payload, 'entry.0.changes.0.value.metadata.phone_number_id', '');
        $secret = (string) ($this->tenantWhatsAppConfig->forPhoneNumberId($phoneNumberId)['app_secret'] ?? '');

        if ($secret !== '') {
            if ($signature === '') return response()->json(['error' => 'missing_signature'], 401);
            $calculated = 'sha256=' . hash_hmac('sha256', $request->getContent(), $secret, false);

            if (!hash_equals($calculated, $signature)) {
                return response()->json(['error' => 'invalid_signature'], 401);
            }
        }

        return $next($request);
    }
}
