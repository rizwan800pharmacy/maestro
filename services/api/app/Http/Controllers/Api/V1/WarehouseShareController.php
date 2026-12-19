<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WarehouseShareController extends Controller
{
    public function create(Request $request): JsonResponse
    {
        $configured = (string) config('services.support.integration_token');
        $provided = (string) $request->header('X-Support-Integration-Token');
        abort_unless($configured !== '' && $provided !== '' && hash_equals($configured, $provided), 401);
        $data = $request->validate([
            'external_key' => ['required', 'string', 'max:190'],
            'warehouse_ids' => ['required', 'array', 'min:1', 'max:5'],
            'warehouse_ids.*' => ['required', 'string', 'max:50', 'distinct'],
            'lead_id' => ['nullable', 'string', 'max:50'],
        ]);
        $ids = Warehouse::where('status', 'published')->whereIn('public_id', $data['warehouse_ids'])->pluck('public_id')->all();
        abort_unless(count($ids) === count($data['warehouse_ids']), 422, 'Only currently published warehouses can be shared.');
        // The same conversation and selection always yield the same opaque token without storing it in plaintext.
        $token = hash_hmac('sha256', $data['external_key'], (string) config('app.key'));
        $hash = hash('sha256', $token);
        $inserted = DB::table('warehouse_share_links')->insertOrIgnore(['token_hash' => $hash, 'external_key' => $data['external_key'], 'warehouse_ids' => json_encode($data['warehouse_ids'], JSON_THROW_ON_ERROR), 'lead_id' => $data['lead_id'] ?? null, 'created_at' => now(), 'updated_at' => now()]);
        $link = DB::table('warehouse_share_links')->where('external_key', $data['external_key'])->first();
        abort_unless($link && hash_equals($link->token_hash, $hash) && json_decode($link->warehouse_ids, true) === $data['warehouse_ids'] && $link->lead_id === ($data['lead_id'] ?? null), 409, 'Share key already used for a different selection.');
        $settings = PlatformSetting::where('group', 'integrations')->where('key', 'channels')->first()?->value ?? [];
        $base = rtrim((string) ($settings['public_app_url'] ?? config('app.frontend_url') ?? config('app.url')), '/');
        return response()->json(['data' => ['url' => $base.'/share/warehouses?token='.$token]], $inserted ? 201 : 200);
    }

    public function show(string $token): JsonResponse
    {
        abort_unless((bool) preg_match('/^[a-f0-9]{64}$/', $token), 404);
        $link = DB::table('warehouse_share_links')->where('token_hash', hash('sha256', $token))->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->first();
        abort_unless($link, 404);
        $ids = json_decode($link->warehouse_ids, true) ?: [];
        $items = Warehouse::where('status', 'published')->whereIn('public_id', $ids)->get(['public_id', 'name', 'city', 'storage_type', 'available_capacity_sqm', 'indicative_rate', 'rate_period', 'image_urls']);
        return response()->json(['data' => $items->map(fn ($w) => ['id' => $w->public_id, 'name' => $w->name, 'city' => $w->city, 'storage_type' => $w->storage_type, 'available_capacity_sqm' => $w->available_capacity_sqm, 'indicative_rate' => $w->indicative_rate, 'rate_period' => $w->rate_period, 'image_urls' => $w->image_urls])->values()]);
    }

    public function visit(Request $request, string $token): JsonResponse
    {
        abort_unless((bool) preg_match('/^[a-f0-9]{64}$/', $token), 404);
        $data = $request->validate(['warehouse_id' => ['nullable', 'string', 'max:50']]);
        $link = DB::table('warehouse_share_links')->where('token_hash', hash('sha256', $token))->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->first();
        abort_unless($link, 404);
        $warehouseId = $data['warehouse_id'] ?? null;
        abort_if($warehouseId && ! in_array($warehouseId, json_decode($link->warehouse_ids, true) ?: [], true), 404);
        DB::transaction(function () use ($link, $warehouseId): void {
            DB::table('warehouse_share_visits')->insert(['warehouse_share_link_id' => $link->id, 'warehouse_public_id' => $warehouseId, 'created_at' => now()]);
            if (! $warehouseId) DB::table('warehouse_share_links')->where('id', $link->id)->increment('visit_count', 1, ['last_visited_at' => now()]);
        });
        return response()->json(['data' => ['recorded' => true]]);
    }
}
