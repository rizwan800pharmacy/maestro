<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\Warehouse;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WarehouseAdminController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Warehouse::query()->with('supplier')->latest();
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn ($builder) => $builder->where('name', 'like', "%{$search}%")->orWhere('reference', 'like', "%{$search}%")->orWhereHas('supplier', fn ($supplier) => $supplier->where('name', 'like', "%{$search}%")));
        }

        return response()->json(['data' => $query->limit(100)->get()->map(fn (Warehouse $warehouse) => $this->resource($warehouse))->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->rules());
        $supplier = Organization::query()->where('public_id', $validated['supplier_id'])->where('type', 'supplier')->firstOrFail();
        $warehouse = Warehouse::create([...$validated, 'supplier_organization_id' => $supplier->id, 'status' => 'draft']);
        $this->audit($request, 'warehouse.created', $warehouse, ['status' => 'draft']);

        return response()->json(['data' => $this->resource($warehouse->load('supplier'))], 201);
    }

    public function show(Warehouse $warehouse): JsonResponse
    {
        $warehouse->load('supplier');
        $bookings = Booking::query()->with('customer')->where('warehouse_id', $warehouse->id)->latest()->limit(100)->get();

        return response()->json(['data' => [...$this->resource($warehouse), 'description' => $warehouse->description, 'supplier_terms' => $warehouse->supplier_terms, 'installments_enabled' => $warehouse->installments_enabled, 'max_installments' => $warehouse->max_installments, 'minimum_deposit_percent' => $warehouse->minimum_deposit_percent, 'bookings' => $bookings->map(fn (Booking $booking) => ['id' => $booking->public_id, 'reference' => $booking->reference, 'customer_name' => $booking->customer->name, 'start_date' => $booking->start_date?->toDateString(), 'end_date' => $booking->end_date?->toDateString(), 'status' => $booking->status, 'total_amount' => $booking->total_amount, 'amount_paid' => $booking->amount_paid, 'currency' => $booking->currency])]]);
    }

    public function updateStatus(Request $request, Warehouse $warehouse): JsonResponse
    {
        $validated = $request->validate(['status' => ['required', Rule::in(['submitted', 'under_review', 'approved', 'published', 'paused', 'rejected', 'archived'])], 'review_notes' => ['nullable', 'string', 'max:2000']]);
        $status = $validated['status'];
        $warehouse->update(['status' => $status, 'review_notes' => $validated['review_notes'] ?? $warehouse->review_notes, 'reviewed_by' => $request->user()->id, 'submitted_at' => $status === 'submitted' ? now() : $warehouse->submitted_at, 'approved_at' => $status === 'approved' ? now() : $warehouse->approved_at, 'published_at' => $status === 'published' ? now() : $warehouse->published_at]);
        $this->audit($request, 'warehouse.status.updated', $warehouse, ['status' => $status]);

        return response()->json(['data' => $this->resource($warehouse->fresh('supplier'))]);
    }

    private function rules(): array
    {
        return ['supplier_id' => ['required', 'string'], 'reference' => ['required', 'string', 'max:40', 'unique:warehouses,reference'], 'name' => ['required', 'string', 'max:180'], 'emirate' => ['required', 'string', 'max:80', Rule::exists('warehouse_options', 'label')->where('group', 'emirate')], 'city' => ['required', 'string', 'max:120'], 'storage_type' => ['required', Rule::exists('warehouse_options', 'key')->where('group', 'storage_type')], 'total_capacity_sqm' => ['required', 'numeric', 'gt:0'], 'available_capacity_sqm' => ['required', 'numeric', 'min:0', 'lte:total_capacity_sqm'], 'indicative_rate' => ['nullable', 'numeric', 'min:0'], 'rate_period' => ['required', Rule::exists('warehouse_options', 'key')->where('group', 'rate_period')]];
    }

    private function resource(Warehouse $warehouse): array
    {
        return ['id' => $warehouse->public_id, 'reference' => $warehouse->reference, 'name' => $warehouse->name, 'supplier_id' => $warehouse->supplier->public_id, 'supplier_name' => $warehouse->supplier->name, 'emirate' => $warehouse->emirate, 'city' => $warehouse->city, 'storage_type' => $warehouse->storage_type, 'total_capacity_sqm' => $warehouse->total_capacity_sqm, 'available_capacity_sqm' => $warehouse->available_capacity_sqm, 'indicative_rate' => $warehouse->indicative_rate, 'rate_period' => $warehouse->rate_period, 'status' => $warehouse->status, 'review_notes' => $warehouse->review_notes];
    }

    private function audit(Request $request, string $action, Warehouse $warehouse, array $after): void
    {
        DB::table('audit_logs')->insert(['actor_id' => $request->user()->id, 'organization_id' => $request->attributes->get('organization')->id, 'action' => $action, 'resource_type' => 'warehouse', 'resource_id' => $warehouse->public_id, 'after' => json_encode($after), 'request_id' => $request->header('X-Request-ID'), 'ip_address' => $request->ip(), 'created_at' => now()]);
    }
}
