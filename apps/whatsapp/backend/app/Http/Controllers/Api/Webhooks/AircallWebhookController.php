<?php

namespace App\Http\Controllers\Api\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\CallSetting;
use App\Models\SaasTenant;
use App\Services\Calls\CallWebhookIngestService;
use App\Services\FeatureGate;
use App\Services\Tenancy\TenantContext;
use App\Services\Tenancy\TenantDatabaseManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AircallWebhookController extends Controller
{
    public function __construct(
        private readonly CallWebhookIngestService $ingestService,
        private readonly FeatureGate $featureGate,
        private readonly TenantContext $tenantContext,
        private readonly TenantDatabaseManager $tenantDatabaseManager
    ) {
    }

    public function handle(Request $request)
    {
        $payload = $request->all();
        $tenantId = $this->resolveTenantId($request, $payload);
        $eventKey = $this->extractEventKey($payload);

        $accepted = $this->ingestService->claimWebhookEvent(
            provider: 'aircall',
            tenantId: $tenantId,
            eventKey: $eventKey,
            headers: $this->safeHeaders($request),
            payload: $payload
        );

        if (!$accepted) {
            return response()->json(['ok' => true, 'duplicate' => true]);
        }

        if ($tenantId > 0) {
            $this->bindTenantContext($tenantId);
        }

        if ($tenantId <= 0 || !$this->featureGate->isEnabled('OMNI_VOICE_AIRCALL', $tenantId)) {
            $this->ingestService->markWebhookProcessed(
                provider: 'aircall',
                tenantId: $tenantId,
                payload: $payload,
                ok: true
            );

            return response()->json([
                'ok' => true,
                'ignored' => true,
                'reason' => 'feature_disabled_or_tenant_unknown',
            ], 202);
        }

        try {
            $callRecordId = $this->ingestService->upsertCallRecord(
                provider: 'aircall',
                tenantId: $tenantId,
                payload: $payload
            );

            $this->ingestService->markWebhookProcessed(
                provider: 'aircall',
                tenantId: $tenantId,
                payload: $payload,
                ok: true
            );

            return response()->json([
                'ok' => true,
                'call_record_id' => $callRecordId,
            ]);
        } catch (\Throwable $e) {
            Log::error('Aircall webhook processing failed', [
                'tenant_id' => $tenantId,
                'error' => $e->getMessage(),
            ]);

            $this->ingestService->markWebhookProcessed(
                provider: 'aircall',
                tenantId: $tenantId,
                payload: $payload,
                ok: false,
                error: $e->getMessage()
            );

            return response()->json([
                'ok' => false,
                'message' => 'Failed to process webhook.',
            ], 500);
        }
    }

    private function bindTenantContext(int $tenantId): void
    {
        $tenant = SaasTenant::query()->find($tenantId);
        if (!$tenant) {
            return;
        }

        $this->tenantContext->setTenant($tenant);
        $this->tenantDatabaseManager->configureForTenant($tenant);
    }

    private function resolveTenantId(Request $request, array $payload): ?int
    {
        $fromPayload = (int) ($payload['tenant_id'] ?? 0);
        if ($fromPayload > 0) {
            return $fromPayload;
        }

        $fromHeader = (int) $request->header('X-Tenant-Id', 0);
        if ($fromHeader > 0) {
            return $fromHeader;
        }

        $accountId = data_get($payload, 'data.company_id')
            ?: data_get($payload, 'company_id')
            ?: data_get($payload, 'data.account_id')
            ?: data_get($payload, 'account_id');

        if (!$accountId) {
            return null;
        }

        $tenantId = CallSetting::query()
            ->withoutGlobalScope('tenant')
            ->where('provider', 'aircall')
            ->where('aircall_account_id', (string) $accountId)
            ->value('tenant_id');

        return $tenantId ? (int) $tenantId : null;
    }

    private function extractEventKey(array $payload): ?string
    {
        $event = data_get($payload, 'event');
        $eventId = data_get($payload, 'event_id')
            ?: data_get($payload, 'data.id')
            ?: data_get($payload, 'id');

        if (!$event && !$eventId) {
            return null;
        }

        return trim((string) $event . ':' . (string) $eventId, ':');
    }

    private function safeHeaders(Request $request): array
    {
        $headers = [];
        $allowList = [
            'x-aircall-signature',
            'x-aircall-event',
            'x-tenant-id',
            'user-agent',
            'content-type',
        ];

        foreach ($allowList as $header) {
            $value = $request->header($header);
            if ($value !== null && $value !== '') {
                $headers[$header] = $value;
            }
        }

        return $headers;
    }
}

