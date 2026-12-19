<?php

namespace App\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class WebhookIngestService
{
    public function claimEvent(string $provider, ?int $tenantId, ?string $messageId, array $payload): bool
    {
        $payloadHash = $this->hashPayload($payload);

        try {
            DB::connection('mysql')->table('integ_webhook_ingests')->insert([
                'tenant_id' => $tenantId,
                'provider' => $provider,
                'message_id' => $messageId ?: null,
                'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'payload_hash' => $payloadHash,
                'received_at' => now(),
            ]);

            return true;
        } catch (QueryException $e) {
            if ((int) $e->getCode() === 23000) {
                return false;
            }

            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function hashPayload(array $payload): string
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            $json = serialize($payload);
        }

        return hash('sha256', $json);
    }
}

