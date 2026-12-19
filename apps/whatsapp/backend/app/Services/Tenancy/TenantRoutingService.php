<?php

namespace App\Services\Tenancy;

use App\Models\SaasTenant;
use Illuminate\Support\Str;

class TenantRoutingService
{
    /**
     * @param array<string, mixed> $value
     * @param array<string, mixed> $message
     */
    public function resolveTenantId(array $value, array $message = [], ?string $phoneNumberId = null): ?int
    {
        $haystack = $this->buildHaystack($value, $message, $phoneNumberId);

        $tenants = SaasTenant::query()
            ->select(['id', 'name', 'slug', 'inbound_keywords_text', 'inbound_route_priority', 'is_inbound_default', 'wa_phone_number_id'])
            ->where('status', 'active')
            ->orderByDesc('is_inbound_default')
            ->orderByDesc('inbound_route_priority')
            ->orderBy('id')
            ->get();

        foreach ($tenants as $tenant) {
            $keywords = $this->keywordsForTenant($tenant);
            foreach ($keywords as $keyword) {
                if ($keyword !== '' && str_contains($haystack, $keyword)) {
                    return (int) $tenant->id;
                }
            }
        }

        if ($phoneNumberId !== null && trim($phoneNumberId) !== '') {
            $matched = $tenants
                ->where('wa_phone_number_id', trim($phoneNumberId))
                ->first();

            if ($matched) {
                return (int) $matched->id;
            }
        }

        $defaultTenant = $tenants->firstWhere('is_inbound_default', true);
        return $defaultTenant ? (int) $defaultTenant->id : null;
    }

    /**
     * @param array<string, mixed> $value
     * @param array<string, mixed> $message
     */
    private function buildHaystack(array $value, array $message, ?string $phoneNumberId): string
    {
        $parts = [
            $phoneNumberId ?? '',
            data_get($value, 'metadata.phone_number_id', ''),
            data_get($value, 'referral.source_url', ''),
            data_get($value, 'referral.source_type', ''),
            data_get($value, 'referral.headline', ''),
            data_get($value, 'referral.body', ''),
            data_get($value, 'messages.0.referral.source_url', ''),
            data_get($value, 'messages.0.referral.source_type', ''),
            data_get($value, 'messages.0.referral.headline', ''),
            data_get($value, 'messages.0.referral.body', ''),
            data_get($message, 'text.body', ''),
            data_get($message, 'interactive.button_reply.title', ''),
            data_get($message, 'interactive.button_reply.id', ''),
            data_get($message, 'interactive.list_reply.title', ''),
            data_get($message, 'interactive.list_reply.id', ''),
            data_get($message, 'context.id', ''),
        ];

        $json = json_encode([$value, $message], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (is_string($json) && $json !== '') {
            $parts[] = $json;
        }

        return Str::lower(implode(' ', array_filter(array_map(
            fn ($part) => is_string($part) ? trim($part) : '',
            $parts
        ))));
    }

    /**
     * @param SaasTenant $tenant
     * @return array<int, string>
     */
    private function keywordsForTenant(SaasTenant $tenant): array
    {
        $raw = trim((string) ($tenant->inbound_keywords_text ?? ''));
        if ($raw === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $keywords = [];

        foreach ($lines as $line) {
            $keyword = trim(Str::lower($line));
            if ($keyword !== '') {
                $keywords[] = $keyword;
            }
        }

        return array_values(array_unique($keywords));
    }
}
