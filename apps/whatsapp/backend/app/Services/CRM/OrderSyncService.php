<?php

namespace App\Services\CRM;

use App\Models\Contact;
use App\Models\CrmOrder;
use App\Models\CrmOrderImportRow;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class OrderSyncService
{
    public function __construct(
        private readonly TimelineService $timelineService,
        private readonly ContactIdentityService $contactIdentityService
    ) {
    }

    public function importRows(int $tenantId, string $sourceSystem, array $rows, ?int $actorId = null): array
    {
        $processed = 0;
        $created = 0;
        $updated = 0;
        $failed = 0;
        $errors = [];

        foreach ($rows as $row) {
            $result = $this->importSingleRow($tenantId, $sourceSystem, is_array($row) ? $row : [], $actorId);
            $processed++;

            if ($result['status'] === 'created') {
                $created++;
                continue;
            }
            if ($result['status'] === 'updated' || $result['status'] === 'already_processed') {
                $updated++;
                continue;
            }

            $failed++;
            if (!empty($result['error'])) {
                $errors[] = $result['error'];
            }
        }

        return [
            'processed' => $processed,
            'created' => $created,
            'updated' => $updated,
            'failed' => $failed,
            'errors' => $errors,
        ];
    }

    public function importSingleRow(int $tenantId, string $sourceSystem, array $row, ?int $actorId = null): array
    {
        $idempotencyKey = (string) ($row['idempotency_key'] ?? '');
        if ($idempotencyKey === '') {
            $idempotencyKey = hash('sha256', json_encode($row));
        }

        $importLog = CrmOrderImportRow::query()->firstOrCreate(
            [
                'tenant_id' => $tenantId,
                'source_system' => $sourceSystem,
                'idempotency_key' => $idempotencyKey,
            ],
            [
                'external_order_id' => (string) ($row['external_order_id'] ?? ''),
                'status' => 'pending',
                'raw_payload' => $row,
            ]
        );

        if ($importLog->status === 'processed') {
            return ['status' => 'already_processed'];
        }

        try {
            $normalized = $this->normalizeRow($row);
            $contact = $this->resolveContact($normalized);
            if (!$contact) {
                throw new \RuntimeException('Contact not found for order import row.');
            }

            $existing = CrmOrder::query()
                ->where('tenant_id', $tenantId)
                ->where('source_system', $sourceSystem)
                ->where('external_order_id', $normalized['external_order_id'])
                ->first();

            $payload = [
                'tenant_id' => $tenantId,
                'contact_id' => (int) $contact->id,
                'source_system' => $sourceSystem,
                'external_order_id' => $normalized['external_order_id'],
                'order_no' => $normalized['order_no'],
                'status' => $normalized['status'],
                'currency' => $normalized['currency'],
                'total_amount' => $normalized['total_amount'],
                'placed_at' => $normalized['placed_at'],
                'payload_json' => $normalized['payload_json'],
            ];

            if ($existing) {
                $oldStatus = (string) $existing->status;
                $existing->update($payload);

                if ($oldStatus !== (string) $normalized['status']) {
                    $this->timelineService->addEvent(
                        contactId: (int) $contact->id,
                        type: 'order_status_changed',
                        payload: [
                            'order_id' => (int) $existing->id,
                            'external_order_id' => $normalized['external_order_id'],
                            'order_no' => $normalized['order_no'],
                            'from_status' => $oldStatus,
                            'to_status' => $normalized['status'],
                        ],
                        occurredAt: now(),
                        createdBy: $actorId
                    );
                }

                $importLog->update([
                    'external_order_id' => $normalized['external_order_id'],
                    'status' => 'processed',
                    'error_message' => null,
                    'normalized_payload' => $normalized,
                    'processed_at' => now(),
                ]);

                return ['status' => 'updated', 'order_id' => (int) $existing->id];
            }

            $created = CrmOrder::query()->create($payload);

            $this->timelineService->addEvent(
                contactId: (int) $contact->id,
                type: 'order_created',
                payload: [
                    'order_id' => (int) $created->id,
                    'external_order_id' => $normalized['external_order_id'],
                    'order_no' => $normalized['order_no'],
                    'status' => $normalized['status'],
                    'total_amount' => $normalized['total_amount'],
                    'currency' => $normalized['currency'],
                ],
                occurredAt: $normalized['placed_at'] ?: now(),
                createdBy: $actorId
            );

            $importLog->update([
                'external_order_id' => $normalized['external_order_id'],
                'status' => 'processed',
                'error_message' => null,
                'normalized_payload' => $normalized,
                'processed_at' => now(),
            ]);

            return ['status' => 'created', 'order_id' => (int) $created->id];
        } catch (\Throwable $e) {
            $importLog->update([
                'status' => 'failed',
                'error_message' => Str::limit($e->getMessage(), 1900),
                'processed_at' => now(),
            ]);

            return ['status' => 'failed', 'error' => $e->getMessage()];
        }
    }

    private function normalizeRow(array $row): array
    {
        $externalOrderId = trim((string) ($row['external_order_id'] ?? ''));
        if ($externalOrderId === '') {
            throw new \InvalidArgumentException('external_order_id is required');
        }

        $currency = strtoupper(trim((string) ($row['currency'] ?? 'AED')));
        if ($currency === '') {
            $currency = 'AED';
        }

        $placedAt = null;
        if (!empty($row['placed_at'])) {
            $placedAt = Carbon::parse((string) $row['placed_at']);
        }

        return [
            'external_order_id' => $externalOrderId,
            'order_no' => trim((string) ($row['order_no'] ?? $externalOrderId)),
            'status' => trim((string) ($row['status'] ?? 'new')),
            'currency' => $currency,
            'total_amount' => (float) ($row['total_amount'] ?? 0),
            'placed_at' => $placedAt,
            'phone_e164' => isset($row['phone_e164']) ? trim((string) $row['phone_e164']) : null,
            'wa_id' => isset($row['wa_id']) ? trim((string) $row['wa_id']) : null,
            'contact_id' => isset($row['contact_id']) ? (int) $row['contact_id'] : null,
            'payload_json' => $row,
        ];
    }

    private function resolveContact(array $normalized): ?Contact
    {
        if (!empty($normalized['contact_id'])) {
            return Contact::query()->where('id', (int) $normalized['contact_id'])->first();
        }

        $phone = $normalized['phone_e164'] ?? null;
        $waId = $normalized['wa_id'] ?? null;
        if (!$phone && !$waId) {
            return null;
        }

        return $this->contactIdentityService->resolveOrCreate(
            waId: $waId,
            phoneE164: $phone,
            attributes: ['locale' => 'en']
        );
    }
}
