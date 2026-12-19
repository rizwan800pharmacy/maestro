<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CrmOrderImportRow;
use App\Services\CRM\OrderSyncService;
use Illuminate\Http\Request;

class CrmOrderImportRowsController extends Controller
{
    public function __construct(
        private readonly OrderSyncService $orderSyncService
    ) {
    }

    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => 'nullable|string|in:pending,processed,failed',
            'source_system' => 'nullable|string|max:64',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $perPage = (int) ($validated['per_page'] ?? 20);
        $rows = CrmOrderImportRow::query()
            ->when(!empty($validated['status']), fn ($q) => $q->where('status', $validated['status']))
            ->when(!empty($validated['source_system']), fn ($q) => $q->where('source_system', $validated['source_system']))
            ->orderByRaw("FIELD(status, 'failed', 'pending', 'processed')")
            ->orderByDesc('updated_at')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $rows->items(),
            'meta' => [
                'total' => $rows->total(),
                'current_page' => $rows->currentPage(),
                'last_page' => $rows->lastPage(),
                'per_page' => $rows->perPage(),
            ],
        ]);
    }

    public function retry(Request $request, string $rowId)
    {
        $row = CrmOrderImportRow::query()->findOrFail($rowId);
        $rawPayload = is_array($row->raw_payload) ? $row->raw_payload : [];
        if ($rawPayload === []) {
            abort(422, 'Import row payload is empty and cannot be retried.');
        }

        $tenantId = (int) ($request->user()?->tenant_id ?: 0);
        abort_unless($tenantId > 0, 422, 'Tenant context is required.');

        $result = $this->orderSyncService->importSingleRow(
            tenantId: $tenantId,
            sourceSystem: (string) $row->source_system,
            row: array_merge($rawPayload, ['idempotency_key' => $row->idempotency_key]),
            actorId: $request->user()?->id ? (int) $request->user()->id : null
        );

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }
}

