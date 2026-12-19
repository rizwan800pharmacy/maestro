<?php

namespace App\Services\CRM;

use App\Models\Contact;
use App\Services\AuditLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ContactService
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {
    }

    public function paginate(?string $search = null, int $perPage = 100): LengthAwarePaginator
    {
        return Contact::query()
            ->with('conversations:id,contact_id,assigned_to')
            ->where('blocked', false)
            ->when($search !== null && trim($search) !== '', function ($query) use ($search) {
                $like = '%' . trim($search) . '%';
                $query->where(function ($inner) use ($like) {
                    $inner->where('phone_e164', 'like', $like)
                        ->orWhere('wa_id', 'like', $like)
                        ->orWhere('name', 'like', $like)
                        ->orWhere('lastname', 'like', $like);
                });
            })
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function create(array $data): Contact
    {
        $data = $this->normalizeContactData($data);

        return Contact::query()->create($data);
    }

    public function update(Contact $contact, array $data): Contact
    {
        $data = $this->normalizeContactData($data, $contact);
        $before = $contact->getAttributes();

        $contact->update($data);

        $changes = $contact->getChanges();
        unset($changes['updated_at']);
        if ($changes !== []) {
            $from = [];
            foreach (array_keys($changes) as $column) {
                $from[$column] = $before[$column] ?? null;
            }

            $this->auditLogService->log(
                event: 'crm.contact.updated',
                fromValue: $from,
                toValue: $changes,
                note: $this->auditLogService->modelNote($contact),
            );
        }

        return $contact->refresh();
    }

    public function findOrCreateByWhatsAppId(string $waId, array $attributes = []): Contact
    {
        $waId = trim($waId);
        $attributes['wa_id'] = $waId;
        $attributes = $this->normalizeContactData($attributes);

        $contact = Contact::query()->where('wa_id', $waId)->first();
        if ($contact) {
            return $contact;
        }

        return Contact::query()->create($attributes);
    }

    private function normalizeContactData(array $data, ?Contact $existing = null): array
    {
        $normalized = $data;

        if (!empty($normalized['phone']) && empty($normalized['phone_e164'])) {
            $normalized['phone_e164'] = (string) $normalized['phone'];
        }

        if (!empty($normalized['language']) && empty($normalized['locale'])) {
            $normalized['locale'] = substr((string) $normalized['language'], 0, 5);
        }

        if (empty($normalized['wa_id'])) {
            $basePhone = $normalized['phone_e164'] ?? $existing?->phone_e164 ?? null;
            if ($basePhone) {
                $normalized['wa_id'] = preg_replace('/\D+/', '', (string) $basePhone) ?: null;
            }
        }

        if (empty($normalized['locale'])) {
            $normalized['locale'] = $existing?->locale ?: 'en';
        }

        return $normalized;
    }
}
