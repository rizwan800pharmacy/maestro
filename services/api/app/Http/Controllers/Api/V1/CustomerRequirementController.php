<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CustomerRequirement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CustomerRequirementController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $membership = $request->user()->memberships()->where('status', 'active')->whereHas('organization', fn ($query) => $query->where('type', 'customer')->where('status', 'active'))->with('organization')->firstOrFail();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'], 'emirate' => ['required', 'string', 'max:80', Rule::exists('warehouse_options', 'label')->where('group', 'emirate')], 'city' => ['nullable', 'string', 'max:120'],
            'storage_type' => ['required', Rule::exists('warehouse_options', 'key')->where('group', 'storage_type')], 'required_capacity_sqm' => ['required', 'numeric', 'gt:0'],
            'required_from' => ['nullable', 'date'], 'required_until' => ['nullable', 'date', 'after_or_equal:required_from'], 'goods_description' => ['nullable', 'string', 'max:2000'], 'handling_requirements' => ['nullable', 'string', 'max:2000'],
        ]);
        $requirement = DB::transaction(function () use ($request, $membership, $data): CustomerRequirement {
            $item = CustomerRequirement::create([...$data, 'customer_organization_id' => $membership->organization_id, 'reference' => 'REQ-'.now()->format('Ymd').'-'.str()->upper(str()->random(6)), 'status' => 'received', 'created_by' => $request->user()->id]);
            $eventId = (string) str()->ulid();
            DB::table('event_outbox')->insert(['id' => $eventId, 'event_name' => 'requirement.created', 'aggregate_type' => 'customer_requirement', 'aggregate_id' => $item->public_id, 'payload' => json_encode(['reference' => $item->reference, 'status' => $item->status]), 'deduplication_key' => 'requirement.created:'.$item->public_id, 'occurred_at' => now(), 'available_at' => now()]);

            return $item;
        });

        return response()->json(['data' => ['id' => $requirement->public_id, 'reference' => $requirement->reference, 'status' => $requirement->status]], 201);
    }
}
