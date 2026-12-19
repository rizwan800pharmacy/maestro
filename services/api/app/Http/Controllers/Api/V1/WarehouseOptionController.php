<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\WarehouseOption;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WarehouseOptionController extends Controller
{
    public function publicIndex(): JsonResponse
    {
        return response()->json(['data' => $this->grouped(true)]);
    }

    public function index(): JsonResponse
    {
        return response()->json(['data' => $this->grouped(false)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['group' => ['required', Rule::in($this->groups())], 'key' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9_]+$/', Rule::unique('warehouse_options')->where('group', $request->input('group'))], 'label' => ['required', 'string', 'max:160'], 'active' => ['sometimes', 'boolean'], 'sort_order' => ['sometimes', 'integer', 'min:0']]);
        $option = WarehouseOption::create($data);

        return response()->json(['data' => $this->resource($option)], 201);
    }

    public function update(Request $request, WarehouseOption $option): JsonResponse
    {
        $data = $request->validate(['label' => ['required', 'string', 'max:160'], 'active' => ['required', 'boolean'], 'sort_order' => ['required', 'integer', 'min:0']]);
        $option->update($data);

        return response()->json(['data' => $this->resource($option)]);
    }

    private function grouped(bool $activeOnly): array
    {
        $query = WarehouseOption::query()->orderBy('group')->orderBy('sort_order')->orderBy('label');
        if ($activeOnly) {
            $query->where('active', true);
        }

        return $query->get()->groupBy('group')->map(fn ($items) => $items->map(fn ($item) => $this->resource($item))->values())->all();
    }

    private function resource(WarehouseOption $option): array
    {
        return ['id' => $option->public_id, 'group' => $option->group, 'key' => $option->key, 'label' => $option->label, 'active' => $option->active, 'sort_order' => $option->sort_order];
    }

    private function groups(): array
    {
        return ['storage_type', 'operation_type', 'storage_category', 'carrier_type', 'service', 'rate_period', 'price_unit', 'area_unit', 'height_unit', 'country', 'city', 'emirate'];
    }
}
