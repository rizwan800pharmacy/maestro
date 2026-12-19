<?php

namespace App\Observers;

use App\Models\SaasPlan;
use App\Models\SaasPlanFeature;
use App\Models\SaasTenant;
use App\Models\SaasTenantFeatureOverride;
use App\Models\SaasTenantSubscription;
use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Model;

class SaasAuditObserver
{
    public function __construct(private readonly AuditLogService $auditLogService)
    {
    }

    public function created(Model $model): void
    {
        $eventPrefix = $this->resolveEventPrefix($model);
        if ($eventPrefix === null) {
            return;
        }

        $this->auditLogService->log(
            event: "{$eventPrefix}.created",
            toValue: $model->getAttributes(),
            note: $this->auditLogService->modelNote($model),
        );
    }

    public function updated(Model $model): void
    {
        $eventPrefix = $this->resolveEventPrefix($model);
        if ($eventPrefix === null) {
            return;
        }

        $changed = $model->getChanges();
        unset($changed['updated_at']);

        if ($changed === []) {
            return;
        }

        $fromValue = [];
        $toValue = [];

        foreach ($changed as $column => $newValue) {
            $fromValue[$column] = $model->getOriginal($column);
            $toValue[$column] = $newValue;
        }

        $this->auditLogService->log(
            event: "{$eventPrefix}.updated",
            fromValue: $fromValue,
            toValue: $toValue,
            note: $this->auditLogService->modelNote($model),
        );
    }

    public function deleted(Model $model): void
    {
        $eventPrefix = $this->resolveEventPrefix($model);
        if ($eventPrefix === null) {
            return;
        }

        $this->auditLogService->log(
            event: "{$eventPrefix}.deleted",
            fromValue: $model->getOriginal(),
            note: $this->auditLogService->modelNote($model),
        );
    }

    private function resolveEventPrefix(Model $model): ?string
    {
        return match (true) {
            $model instanceof SaasTenant => 'saas.tenant',
            $model instanceof SaasPlan => 'saas.plan',
            $model instanceof SaasPlanFeature => 'saas.plan_feature',
            $model instanceof SaasTenantSubscription => 'saas.subscription',
            $model instanceof SaasTenantFeatureOverride => 'saas.feature_override',
            default => null,
        };
    }
}

