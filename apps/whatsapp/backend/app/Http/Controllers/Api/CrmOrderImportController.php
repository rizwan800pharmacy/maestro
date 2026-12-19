<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CRM\OrderSyncService;
use Illuminate\Http\Request;

class CrmOrderImportController extends Controller
{
    public function __construct(
        private readonly OrderSyncService $orderSyncService
    ) {
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'source_system' => 'required|string|max:64',
            'rows' => 'required|array|min:1',
            'rows.*.external_order_id' => 'required|string|max:191',
            'rows.*.order_no' => 'nullable|string|max:191',
            'rows.*.status' => 'nullable|string|max:64',
            'rows.*.currency' => 'nullable|string|max:3',
            'rows.*.total_amount' => 'nullable|numeric',
            'rows.*.placed_at' => 'nullable|date',
            'rows.*.contact_id' => 'nullable|integer|exists:contacts,id',
            'rows.*.phone_e164' => 'nullable|string|max:32',
            'rows.*.wa_id' => 'nullable|string|max:32',
            'rows.*.idempotency_key' => 'nullable|string|max:191',
        ]);

        $tenantId = (int) ($request->user()?->tenant_id ?? 0);
        abort_unless($tenantId > 0, 422, 'Tenant context is required.');

        $summary = $this->orderSyncService->importRows(
            tenantId: $tenantId,
            sourceSystem: (string) $validated['source_system'],
            rows: $validated['rows'],
            actorId: $request->user()?->id ? (int) $request->user()->id : null
        );

        return response()->json([
            'success' => true,
            'data' => $summary,
        ]);
    }
}

