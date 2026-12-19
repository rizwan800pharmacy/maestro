<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CapacityHold;
use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class PublicCatalogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'size:2'],
            'storage_type' => ['nullable', 'string', 'max:50'],
            'operation_type' => ['nullable', Rule::in(['logistics', 'leasing', 'both'])],
            'storage_category' => ['nullable', 'string', 'max:80'],
            'carrier_type' => ['nullable', 'string', 'max:80'],
            'service' => ['nullable', 'string', 'max:80'],
            'security_feature' => ['nullable', 'string', 'max:80'],
            'certification' => ['nullable', 'string', 'max:80'],
            'quantity' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['nullable', Rule::in(['sqm', 'sq_ft'])],
            'required_from' => ['nullable', 'date'],
            'required_until' => ['nullable', 'date', 'after_or_equal:required_from'],
            'air_conditioned' => ['nullable', 'boolean'],
            'fire_safety_system' => ['nullable', 'boolean'],
            'security_24_7' => ['nullable', 'boolean'],
            'backup_power' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['recommended', 'price', 'capacity', 'newest', 'name'])],
        ]);
        $query = Warehouse::query()->where('status', 'published')->with('supplier')->withAvg(['reviews' => fn ($query) => $query->where('status', 'published')], 'rating')->withCount(['reviews' => fn ($query) => $query->where('status', 'published')]);
        if ($country = $filters['country'] ?? null) {
            $query->where('country', strtoupper($country));
        }
        if ($search = trim((string) ($filters['q'] ?? ''))) {
            $term = '%'.mb_strtolower($search).'%';
            $query->where(fn ($builder) => $builder->whereRaw('lower(name) like ?', [$term])->orWhereRaw('lower(reference) like ?', [$term])->orWhereRaw('lower(city) like ?', [$term])->orWhereRaw('lower(address) like ?', [$term]));
        }
        if ($location = trim((string) ($filters['location'] ?? ''))) {
            $term = '%'.mb_strtolower($location).'%';
            $query->where(fn ($builder) => $builder->whereRaw('lower(emirate) like ?', [$term])->orWhereRaw('lower(city) like ?', [$term])->orWhereRaw('lower(address) like ?', [$term]));
        }
        if ($type = trim((string) ($filters['storage_type'] ?? ''))) {
            $query->where('storage_type', $type);
        }
        if ($operation = $filters['operation_type'] ?? null) {
            $query->whereIn('operation_type', [$operation, 'both']);
        }
        foreach (['storage_category' => 'storage_categories', 'carrier_type' => 'carrier_types', 'service' => 'services', 'security_feature' => 'security_features', 'certification' => 'certifications'] as $filter => $column) {
            if ($value = $filters[$filter] ?? null) {
                $query->whereJsonContains($column, $value);
            }
        }
        foreach (['air_conditioned', 'fire_safety_system', 'security_24_7', 'backup_power'] as $control) {
            if ($request->has($control)) {
                $query->where($control, $request->boolean($control));
            }
        }
        $quantity = (float) ($filters['quantity'] ?? 0);
        if (($filters['unit'] ?? 'sqm') === 'sq_ft') {
            $quantity /= 10.7639;
        }
        if ($quantity > 0) {
            $query->where('available_capacity_sqm', '>=', $quantity);
        }
        $sort = $filters['sort'] ?? 'recommended';
        match ($sort) {
            'price' => $query->orderByRaw('indicative_rate is null')->orderBy('indicative_rate'),
            'capacity' => $query->orderByDesc('available_capacity_sqm'),
            'name' => $query->orderBy('name'),
            default => $query->orderByDesc('published_at'),
        };
        $warehouses = $query->limit(100)->get();
        if (! empty($filters['required_from']) && ! empty($filters['required_until'])) {
            $from = $filters['required_from'];
            $until = $filters['required_until'];
            $reserved = CapacityHold::query()->whereIn('warehouse_id', $warehouses->pluck('id'))->whereIn('status', ['active', 'allocated'])->whereDate('start_date', '<=', $until)->whereDate('end_date', '>=', $from)->selectRaw('warehouse_id, sum(capacity_sqm) as reserved')->groupBy('warehouse_id')->pluck('reserved', 'warehouse_id');
            $warehouses = $warehouses->filter(fn (Warehouse $warehouse) => (float) $warehouse->available_capacity_sqm - (float) ($reserved[$warehouse->id] ?? 0) >= $quantity)->values();
        }

        return response()->json(['data' => $warehouses->map(fn (Warehouse $warehouse) => $this->resource($warehouse))->values(), 'meta' => ['count' => $warehouses->count(), 'filters' => $filters]]);
    }

    public function nearby(Request $request): JsonResponse
    {
        $input = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'quantity' => ['nullable', 'numeric', 'gt:0', 'max:10000000'],
        ]);
        $lat = deg2rad((float) $input['latitude']);
        $lng = deg2rad((float) $input['longitude']);
        $query = Warehouse::query()->where('status', 'published')
            ->whereNotNull('latitude')->whereBetween('latitude', [-90, 90])
            ->whereNotNull('longitude')->whereBetween('longitude', [-180, 180]);
        if (! empty($input['quantity'])) $query->where('available_capacity_sqm', '>=', $input['quantity']);
        $matches = $query->get(['public_id', 'name', 'city', 'latitude', 'longitude'])->map(function ($warehouse) use ($lat, $lng) {
            $dlat = deg2rad((float) $warehouse->latitude) - $lat;
            $dlng = deg2rad((float) $warehouse->longitude) - $lng;
            $a = sin($dlat / 2) ** 2 + cos($lat) * cos(deg2rad((float) $warehouse->latitude)) * sin($dlng / 2) ** 2;
            return ['id' => $warehouse->public_id, 'name' => $warehouse->name, 'city' => $warehouse->city,
                'distance_km' => round(6371 * 2 * asin(sqrt(min(1, $a))), 1)];
        })->sortBy('distance_km')->take(5)->values();
        return response()->json(['data' => $matches]);
    }

    public function show(string $warehouse): JsonResponse
    {
        $warehouse = Warehouse::query()->with(['supplier', 'reviews' => fn ($query) => $query->where('status', 'published')->latest()->limit(20)])->withAvg(['reviews' => fn ($query) => $query->where('status', 'published')], 'rating')->withCount(['reviews' => fn ($query) => $query->where('status', 'published')])->where(fn ($query) => $query->where('public_id', $warehouse)->orWhere('reference', $warehouse))->firstOrFail();
        abort_unless($warehouse->status === 'published', 404);

        return response()->json(['data' => $this->resource($warehouse->load('supplier'))]);
    }

    public function filters(): JsonResponse
    {
        $published = Warehouse::query()->where('status', 'published');

        return response()->json(['data' => [
            'locations' => (clone $published)->select('emirate')->distinct()->orderBy('emirate')->pluck('emirate'),
            'storage_types' => (clone $published)->select('storage_type')->distinct()->orderBy('storage_type')->pluck('storage_type'),
        ]]);
    }

    private function resource(Warehouse $warehouse): array
    {
        return [
            'id' => $warehouse->public_id, 'reference' => $warehouse->reference, 'name' => $warehouse->name,
            'supplier_name' => $warehouse->supplier->name, 'country' => $warehouse->country, 'emirate' => $warehouse->emirate, 'city' => $warehouse->city,
            'storage_type' => $warehouse->storage_type, 'total_capacity_sqm' => $warehouse->total_capacity_sqm,
            'available_capacity_sqm' => $warehouse->available_capacity_sqm, 'indicative_rate' => $warehouse->indicative_rate,
            'rate_period' => $warehouse->rate_period, 'price_unit' => $warehouse->price_unit, 'handling_fee' => $warehouse->handling_fee,
            'inbound_handling_fee' => $warehouse->inbound_handling_fee, 'outbound_handling_fee' => $warehouse->outbound_handling_fee,
            'other_charges' => $warehouse->other_charges, 'description' => $warehouse->description, 'address' => $warehouse->address,
            'latitude' => $warehouse->latitude, 'longitude' => $warehouse->longitude, 'clear_height' => $warehouse->clear_height,
            'clear_height_unit' => $warehouse->clear_height_unit, 'warehouse_area' => $warehouse->warehouse_area,
            'warehouse_area_unit' => $warehouse->warehouse_area_unit, 'open_storage_area' => $warehouse->open_storage_area,
            'open_storage_area_unit' => $warehouse->open_storage_area_unit, 'operation_type' => $warehouse->operation_type,
            'air_conditioned' => $warehouse->air_conditioned, 'pallet_positions' => $warehouse->pallet_positions,
            'loading_docks' => $warehouse->loading_docks, 'operating_hours' => $warehouse->operating_hours,
            'fire_safety_system' => $warehouse->fire_safety_system, 'security_24_7' => $warehouse->security_24_7,
            'backup_power' => $warehouse->backup_power, 'storage_categories' => $warehouse->storage_categories,
            'carrier_types' => $warehouse->carrier_types, 'services' => $warehouse->services, 'security_features' => $warehouse->security_features,
            'certifications' => $warehouse->certifications, 'image_urls' => $warehouse->image_urls, 'video_urls' => $warehouse->video_urls,
            'documents' => DB::table('supplier_documents')->where('warehouse_id', $warehouse->id)->where('visibility', 'public')->where('status', '!=', 'rejected')->orderBy('name')->get(['public_id', 'name', 'type', 'url', 'expires_at', 'status', 'notes'])->values(),
            'rating' => $warehouse->reviews_avg_rating ? round((float) $warehouse->reviews_avg_rating, 1) : null, 'review_count' => $warehouse->reviews_count ?? 0,
            'reviews' => $warehouse->relationLoaded('reviews') ? $warehouse->reviews->map(fn ($review) => ['rating' => $review->rating, 'title' => $review->title, 'comment' => $review->comment, 'created_at' => $review->created_at]) : [],
            'published_at' => $warehouse->published_at,
        ];
    }
}
