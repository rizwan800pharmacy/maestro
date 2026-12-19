<?php

namespace App\Services\Tenancy;

use App\Models\SaasTenant;

class TenantWhatsAppConfig
{
    public function __construct(
        private readonly TenantContext $tenantContext
    ) {
    }

    public function forCurrentTenant(): array
    {
        return $this->forTenantId($this->tenantContext->tenantId());
    }

    public function forTenantId(?int $tenantId): array
    {
        $tenant = null;
        if ($tenantId) {
            $tenant = SaasTenant::query()->find($tenantId);
        }

        if (!$tenant) {
            $tenant = SaasTenant::query()
                ->where('is_default', true)
                ->orWhere('slug', 'default')
                ->orderByDesc('is_default')
                ->first();
        }

        return $this->normalize($tenant);
    }

    public function forPhoneNumberId(?string $phoneNumberId): array
    {
        $phoneNumberId = trim((string) $phoneNumberId);
        if ($phoneNumberId !== '') {
            $tenant = SaasTenant::query()
                ->where('wa_phone_number_id', $phoneNumberId)
                ->orderByDesc('is_inbound_default')
                ->orderByDesc('inbound_route_priority')
                ->orderBy('id')
                ->first();
            if ($tenant) {
                return $this->normalize($tenant);
            }
        }

        return $this->forCurrentTenant();
    }

    public function forVerifyToken(string $verifyToken): array
    {
        $verifyToken = trim($verifyToken);
        if ($verifyToken !== '') {
            $tenant = SaasTenant::query()
                ->where('wa_verify_token', $verifyToken)
                ->first();
            if ($tenant) {
                return $this->normalize($tenant);
            }
        }

        return $this->forCurrentTenant();
    }

    private function normalize(?SaasTenant $tenant): array
    {
        return [
            'tenant_id' => $tenant?->id,
            'access_token' => (string) ($tenant?->wa_access_token ?: config('services.whatsapp.access_token', '')),
            'phone_number_id' => (string) ($tenant?->wa_phone_number_id ?: config('services.whatsapp.phone_number_id', '')),
            'app_secret' => (string) ($tenant?->wa_app_secret ?: config('services.whatsapp.app_secret', '')),
            'verify_token' => (string) ($tenant?->wa_verify_token ?: config('services.whatsapp.verify_token', '')),
            'business_account_id' => (string) ($tenant?->wa_business_account_id ?: config('services.whatsapp.business_account_id', '')),
        ];
    }
}
