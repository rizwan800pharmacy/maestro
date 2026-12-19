<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CustomerRequirement;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RequirementAdminController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = CustomerRequirement::query()->with('customer')->latest();
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn ($builder) => $builder->where('title', 'like', "%{$search}%")->orWhere('reference', 'like', "%{$search}%")->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', "%{$search}%")));
        }

        return response()->json(['data' => $query->limit(100)->get()->map(fn (CustomerRequirement $item) => $this->resource($item))->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->rules());
        $customer = Organization::query()->where('public_id', $validated['customer_id'])->where('type', 'customer')->firstOrFail();
        $item = CustomerRequirement::create([...$validated, 'customer_organization_id' => $customer->id, 'created_by' => $request->user()->id, 'status' => 'received']);
        $this->record($request, 'requirement.created', $item, ['status' => 'received']);

        return response()->json(['data' => $this->resource($item->load('customer'))], 201);
    }

    public function updateStatus(Request $request, CustomerRequirement $requirement): JsonResponse
    {
        $validated = $request->validate(['status' => ['required', Rule::in(['received', 'qualified', 'matching', 'quoted', 'converted', 'closed', 'cancelled'])]]);
        $requirement->update(['status' => $validated['status'], 'assigned_to' => $request->user()->id]);
        $this->record($request, 'requirement.status.updated', $requirement, ['status' => $validated['status']]);

        return response()->json(['data' => $this->resource($requirement->fresh('customer'))]);
    }

    private function rules(): array
    {
        return ['customer_id' => ['required', 'string'], 'reference' => ['required', 'string', 'max:40', 'unique:customer_requirements,reference'], 'title' => ['required', 'string', 'max:180'], 'emirate' => ['required', 'string', 'max:80'], 'city' => ['nullable', 'string', 'max:120'], 'storage_type' => ['required', Rule::in(['ambient', 'cold', 'frozen', 'open_yard', 'fulfilment'])], 'required_capacity_sqm' => ['required', 'numeric', 'gt:0'], 'required_from' => ['nullable', 'date'], 'required_until' => ['nullable', 'date', 'after_or_equal:required_from'], 'goods_description' => ['nullable', 'string', 'max:2000'], 'handling_requirements' => ['nullable', 'string', 'max:2000']];
    }

    private function resource(CustomerRequirement $item): array
    {
        return ['id' => $item->public_id, 'reference' => $item->reference, 'title' => $item->title, 'customer_id' => $item->customer->public_id, 'customer_name' => $item->customer->name, 'emirate' => $item->emirate, 'city' => $item->city, 'storage_type' => $item->storage_type, 'required_capacity_sqm' => $item->required_capacity_sqm, 'required_from' => $item->required_from?->toDateString(), 'required_until' => $item->required_until?->toDateString(), 'goods_description' => $item->goods_description, 'handling_requirements' => $item->handling_requirements, 'status' => $item->status, 'created_at' => $item->created_at];
    }

    private function record(Request $request, string $action, CustomerRequirement $item, array $after): void
    {
        DB::table('audit_logs')->insert(['actor_id' => $request->user()->id, 'organization_id' => $request->attributes->get('organization')->id, 'action' => $action, 'resource_type' => 'customer_requirement', 'resource_id' => $item->public_id, 'after' => json_encode($after), 'request_id' => $request->header('X-Request-ID'), 'ip_address' => $request->ip(), 'created_at' => now()]);
        $eventId = (string) str()->ulid();
        DB::table('event_outbox')->insert(['id' => $eventId, 'event_name' => $action, 'aggregate_type' => 'customer_requirement', 'aggregate_id' => $item->public_id, 'payload' => json_encode([...$after, 'requirement_id' => $item->public_id]), 'deduplication_key' => $action.':'.$item->public_id.':'.$eventId, 'occurred_at' => now(), 'available_at' => now()]);
    }
}
