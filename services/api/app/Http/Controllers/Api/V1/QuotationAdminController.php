<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CustomerRequirement;
use App\Models\Quotation;
use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class QuotationAdminController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Quotation::query()->with(['requirement.customer', 'warehouse', 'supplier'])->latest();
        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn ($builder) => $builder->where('reference', 'like', "%{$search}%")->orWhereHas('requirement', fn ($requirement) => $requirement->where('title', 'like', "%{$search}%")));
        }

        return response()->json(['data' => $query->limit(100)->get()->map(fn (Quotation $item) => $this->resource($item))->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['requirement_id' => ['required', 'string'], 'warehouse_id' => ['required', 'string'], 'reference' => ['required', 'string', 'max:40', 'unique:quotations,reference'], 'capacity_sqm' => ['required', 'numeric', 'gt:0'], 'rate' => ['required', 'numeric', 'min:0'], 'rate_period' => ['required', Rule::in(['day', 'week', 'month', 'year'])], 'inbound_charge' => ['nullable', 'numeric', 'min:0'], 'outbound_charge' => ['nullable', 'numeric', 'min:0'], 'service_charges' => ['nullable', 'numeric', 'min:0'], 'other_charges' => ['nullable', 'numeric', 'min:0'], 'discount_amount' => ['nullable', 'numeric', 'min:0'], 'tax_amount' => ['nullable', 'numeric', 'min:0'], 'valid_until' => ['required', 'date', 'after_or_equal:today'], 'terms' => ['nullable', 'string', 'max:5000']]);
        $requirement = CustomerRequirement::query()->where('public_id', $data['requirement_id'])->firstOrFail();
        $warehouse = Warehouse::query()->where('public_id', $data['warehouse_id'])->firstOrFail();
        abort_if((float) $data['capacity_sqm'] > (float) $warehouse->available_capacity_sqm, 422, 'Quoted capacity exceeds current warehouse availability.');
        $subtotal = round((float) $data['capacity_sqm'] * (float) $data['rate'], 2);
        $charges = ['inbound_charge' => round((float) ($data['inbound_charge'] ?? $warehouse->inbound_handling_fee ?? $warehouse->handling_fee ?? 0), 2), 'outbound_charge' => round((float) ($data['outbound_charge'] ?? $warehouse->outbound_handling_fee ?? $warehouse->handling_fee ?? 0), 2), 'service_charges' => round((float) ($data['service_charges'] ?? 0), 2), 'other_charges' => round((float) ($data['other_charges'] ?? $warehouse->other_charges ?? 0), 2), 'discount_amount' => round((float) ($data['discount_amount'] ?? 0), 2), 'tax_amount' => round((float) ($data['tax_amount'] ?? 0), 2)];
        $total = max(0, $subtotal + $charges['inbound_charge'] + $charges['outbound_charge'] + $charges['service_charges'] + $charges['other_charges'] - $charges['discount_amount'] + $charges['tax_amount']);
        $item = Quotation::create([...$data, ...$charges, 'customer_requirement_id' => $requirement->id, 'warehouse_id' => $warehouse->id, 'supplier_organization_id' => $warehouse->supplier_organization_id, 'subtotal' => $subtotal, 'total_amount' => $total, 'currency' => 'AED', 'status' => 'draft', 'created_by' => $request->user()->id]);
        $this->record($request, 'quotation.created', $item, ['status' => 'draft', 'total_amount' => $item->total_amount]);

        return response()->json(['data' => $this->resource($item->load(['requirement.customer', 'warehouse', 'supplier']))], 201);
    }

    public function updateStatus(Request $request, Quotation $quotation): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['draft', 'submitted', 'under_review', 'supplier_response', 'countered', 'accepted', 'rejected', 'expired', 'withdrawn'])]]);
        $quotation->update(['status' => $data['status']]);
        if (in_array($data['status'], ['submitted', 'countered'], true)) {
            $quotation->requirement()->update(['status' => 'quoted']);
        }
        $this->record($request, 'quotation.status.updated', $quotation, ['status' => $data['status']]);

        return response()->json(['data' => $this->resource($quotation->fresh(['requirement.customer', 'warehouse', 'supplier']))]);
    }

    private function resource(Quotation $item): array
    {
        return ['id' => $item->public_id, 'reference' => $item->reference, 'requirement_id' => $item->requirement->public_id, 'requirement_title' => $item->requirement->title, 'customer_name' => $item->requirement->customer->name, 'warehouse_id' => $item->warehouse->public_id, 'warehouse_name' => $item->warehouse->name, 'supplier_name' => $item->supplier->name, 'revision' => $item->revision, 'capacity_sqm' => $item->capacity_sqm, 'rate' => $item->rate, 'rate_period' => $item->rate_period, 'subtotal' => $item->subtotal, 'inbound_charge' => $item->inbound_charge, 'outbound_charge' => $item->outbound_charge, 'service_charges' => $item->service_charges, 'other_charges' => $item->other_charges, 'discount_amount' => $item->discount_amount, 'tax_amount' => $item->tax_amount, 'total_amount' => $item->total_amount, 'currency' => $item->currency, 'valid_until' => $item->valid_until->toDateString(), 'status' => $item->status];
    }

    private function record(Request $request, string $action, Quotation $item, array $after): void
    {
        DB::table('audit_logs')->insert(['actor_id' => $request->user()->id, 'organization_id' => $request->attributes->get('organization')->id, 'action' => $action, 'resource_type' => 'quotation', 'resource_id' => $item->public_id, 'after' => json_encode($after), 'request_id' => $request->header('X-Request-ID'), 'ip_address' => $request->ip(), 'created_at' => now()]);
        $id = (string) str()->ulid();
        DB::table('event_outbox')->insert(['id' => $id, 'event_name' => $action, 'aggregate_type' => 'quotation', 'aggregate_id' => $item->public_id, 'payload' => json_encode([...$after, 'quotation_id' => $item->public_id]), 'deduplication_key' => $action.':'.$item->public_id.':'.$id, 'occurred_at' => now(), 'available_at' => now()]);
    }
}
