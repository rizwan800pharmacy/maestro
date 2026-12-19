<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

class AuditLogService
{
    /**
     * @param array<string, mixed>|null $fromValue
     * @param array<string, mixed>|null $toValue
     */
    public function log(string $event, ?array $fromValue = null, ?array $toValue = null, ?string $note = null): void
    {
        try {
            DB::table('audit_logs')->insert([
                'actor_type' => $this->resolveActorType(),
                'actor_id' => $this->resolveActorId(),
                'event' => $event,
                'from_value' => $fromValue ? json_encode($this->sanitize($fromValue), JSON_UNESCAPED_UNICODE) : null,
                'to_value' => $toValue ? json_encode($this->sanitize($toValue), JSON_UNESCAPED_UNICODE) : null,
                'note' => $note,
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function modelNote(Model $model): string
    {
        return sprintf('%s#%s', $model::class, (string) $model->getKey());
    }

    private function resolveActorType(): string
    {
        if (auth('owner')->check()) {
            return 'owner_user';
        }

        if (auth()->check()) {
            return 'user';
        }

        return 'system';
    }

    private function resolveActorId(): ?int
    {
        if (auth('owner')->check()) {
            return (int) auth('owner')->id();
        }

        if (auth()->check()) {
            return (int) auth()->id();
        }

        return null;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function sanitize(array $payload): array
    {
        foreach (['password', 'password_confirmation', 'db_password_enc', 'remember_token'] as $key) {
            if (array_key_exists($key, $payload)) {
                $payload[$key] = '***';
            }
        }

        return $payload;
    }
}

