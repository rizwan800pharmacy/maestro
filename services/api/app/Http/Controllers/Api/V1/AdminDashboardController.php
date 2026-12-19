<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\CrmLead;
use App\Models\CustomerRequirement;
use App\Models\Organization;
use App\Models\PaymentIntent;
use App\Models\Quotation;
use App\Models\SupplierProfile;
use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $published = Warehouse::query()->where('status', 'published');

        return response()->json(['data' => [
            'counts' => [
                'warehouses' => Warehouse::query()->count(),
                'published_warehouses' => (clone $published)->count(),
                'warehouse_reviews' => Warehouse::query()->whereIn('status', ['submitted', 'under_review'])->count(),
                'pending_customer_reviews' => DB::table('warehouse_reviews')->where('status', 'pending')->count(),
                'available_capacity_sqm' => (float) (clone $published)->sum('available_capacity_sqm'),
                'suppliers' => SupplierProfile::query()->count(),
                'pending_suppliers' => SupplierProfile::query()->whereIn('onboarding_status', ['draft', 'pending_review'])->count(),
                'customers' => Organization::query()->where('type', 'customer')->count(),
                'open_requirements' => CustomerRequirement::query()->whereNotIn('status', ['converted', 'closed', 'cancelled'])->count(),
                'active_quotations' => Quotation::query()->whereIn('status', ['submitted', 'under_review', 'supplier_response', 'countered', 'accepted'])->count(),
                'active_bookings' => Booking::query()->whereIn('status', ['pending_payment', 'confirmed', 'active'])->count(),
                'pending_payments' => PaymentIntent::query()->whereIn('status', ['created', 'pending', 'processing'])->count(),
                'open_leads' => CrmLead::query()->whereNotIn('status', ['converted', 'closed'])->count(),
            ],
            'recent_activity' => DB::table('audit_logs')
                ->leftJoin('users', 'users.id', '=', 'audit_logs.actor_id')
                ->latest('audit_logs.created_at')
                ->limit(8)
                ->get(['audit_logs.action', 'audit_logs.resource_type', 'audit_logs.resource_id', 'audit_logs.created_at', 'users.name as actor'])
                ->map(fn ($item) => [
                    'action' => $item->action,
                    'resource_type' => $item->resource_type,
                    'resource_id' => $item->resource_id,
                    'actor' => $item->actor,
                    'created_at' => $item->created_at,
                ]),
        ]]);
    }
}
