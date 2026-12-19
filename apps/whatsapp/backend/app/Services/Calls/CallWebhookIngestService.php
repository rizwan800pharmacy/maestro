<?php

namespace App\Services\Calls;

use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CallWebhookIngestService
{
    public function claimWebhookEvent(
        string $provider,
        ?int $tenantId,
        ?string $eventKey,
        array $headers,
        array $payload
    ): bool {
        $payloadHash = $this->hashPayload($payload);

        try {
            DB::connection('mysql')->table('call_webhook_logs')->insert([
                'tenant_id' => $tenantId,
                'provider' => $provider,
                'event_key' => $eventKey ?: null,
                'headers_json' => json_encode($headers, JSON_UNESCAPED_UNICODE),
                'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'payload_hash' => $payloadHash,
                'received_at' => now(),
                'process_status' => 'received',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return true;
        } catch (QueryException $e) {
            if ((int) $e->getCode() === 23000) {
                return false;
            }

            throw $e;
        }
    }

    public function markWebhookProcessed(
        string $provider,
        ?int $tenantId,
        array $payload,
        bool $ok,
        ?string $error = null
    ): void {
        $payloadHash = $this->hashPayload($payload);

        DB::connection('mysql')->table('call_webhook_logs')
            ->where('provider', $provider)
            ->where('tenant_id', $tenantId)
            ->where('payload_hash', $payloadHash)
            ->update([
                'processed_at' => now(),
                'process_status' => $ok ? 'processed' : 'failed',
                'process_error' => $error ? mb_substr($error, 0, 2000) : null,
                'updated_at' => now(),
            ]);
    }

    public function upsertCallRecord(
        string $provider,
        ?int $tenantId,
        array $payload
    ): ?int {
        $providerCallId = $this->extractProviderCallId($payload);
        if ($providerCallId === null) {
            return null;
        }

        $attributes = [
            'tenant_id' => $tenantId,
            'provider' => $provider,
            'provider_call_id' => $providerCallId,
        ];

        $values = [
            'direction' => data_get($payload, 'data.direction') ?: data_get($payload, 'direction'),
            'status' => data_get($payload, 'data.status') ?: data_get($payload, 'status'),
            'from_number' => data_get($payload, 'data.from') ?: data_get($payload, 'data.from_number'),
            'to_number' => data_get($payload, 'data.to') ?: data_get($payload, 'data.to_number'),
            'started_at' => $this->parseDate(data_get($payload, 'data.started_at') ?: data_get($payload, 'started_at')),
            'answered_at' => $this->parseDate(data_get($payload, 'data.answered_at') ?: data_get($payload, 'answered_at')),
            'ended_at' => $this->parseDate(data_get($payload, 'data.ended_at') ?: data_get($payload, 'ended_at')),
            'duration_seconds' => $this->toInt(data_get($payload, 'data.duration') ?: data_get($payload, 'duration')),
            'hangup_reason' => data_get($payload, 'data.hangup_reason') ?: data_get($payload, 'hangup_reason'),
            'disposition' => data_get($payload, 'data.disposition') ?: data_get($payload, 'disposition'),
            'recording_id' => data_get($payload, 'data.recording.id') ?: data_get($payload, 'recording.id'),
            'recording_url' => data_get($payload, 'data.recording.url') ?: data_get($payload, 'recording.url'),
            'recording_status' => data_get($payload, 'data.recording.status') ?: data_get($payload, 'recording.status'),
            'recording_duration_seconds' => $this->toInt(
                data_get($payload, 'data.recording.duration') ?: data_get($payload, 'recording.duration')
            ),
            'meta_json' => json_encode([
                'event' => data_get($payload, 'event'),
                'raw' => $payload,
            ], JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ];

        DB::connection('mysql')->table('call_records')->updateOrInsert(
            $attributes,
            $values + ['created_at' => now()]
        );

        return (int) DB::connection('mysql')->table('call_records')
            ->where($attributes)
            ->value('id');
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

    private function extractProviderCallId(array $payload): ?string
    {
        $id = data_get($payload, 'data.id')
            ?: data_get($payload, 'data.call_id')
            ?: data_get($payload, 'call.id')
            ?: data_get($payload, 'call_id')
            ?: data_get($payload, 'id');

        if ($id === null || $id === '') {
            return null;
        }

        return (string) $id;
    }

    private function parseDate(mixed $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        try {
            return Carbon::parse((string) $value)->toDateTimeString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function toInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (int) $value : null;
    }
}

