<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademyBooking;
use App\Models\AcademyPayment;
use App\Models\AcademySale;
use App\Models\ClassSession;
use App\Models\CrmLead;
use App\Models\CrmLeadAttribution;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BusinessReportsController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext)
    {
    }

    private function resolveTenantContext(Request $request): array
    {
        $authUser = $request->user();
        $isSuperAdmin = (bool) ($authUser?->is_super_admin ?? false);
        $tenantId = (int) ($authUser?->tenant_id ?: $this->tenantContext->tenantId() ?: 0);

        if ($tenantId <= 0 && !$isSuperAdmin) {
            abort(422, 'Tenant context not found for current user.');
        }

        return [$tenantId, $isSuperAdmin];
    }

    public function summary(Request $request)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);
        $applyTenantScope = fn ($query) => $query->when(!$isSuperAdmin && $tenantId > 0, fn ($inner) => $inner->where('tenant_id', $tenantId));

        $paidPayments = $applyTenantScope(AcademyPayment::query())->where('status', 'paid');

        return response()->json([
            'success' => true,
            'data' => [
                'totals' => [
                    'open_leads' => $applyTenantScope(CrmLead::query())->where('status', 'open')->count(),
                    'won_sales' => $applyTenantScope(AcademySale::query())->where('status', 'won')->count(),
                    'confirmed_bookings' => $applyTenantScope(AcademyBooking::query())->where('status', 'confirmed')->count(),
                    'upcoming_sessions' => $applyTenantScope(ClassSession::query())->whereDate('session_date', '>=', now()->toDateString())->count(),
                    'pending_payments' => $applyTenantScope(AcademyPayment::query())->whereIn('status', ['pending', 'partial'])->count(),
                    'revenue_collected' => (float) (clone $paidPayments)->sum('amount'),
                ],
                'source_performance' => $applyTenantScope(CrmLeadAttribution::query())
                    ->select('source_channel', 'utm_source', DB::raw('COUNT(*) as leads_count'))
                    ->groupBy('source_channel', 'utm_source')
                    ->orderByDesc('leads_count')
                    ->limit(10)
                    ->get(),
                'payment_status' => $applyTenantScope(AcademyPayment::query())
                    ->select('status', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount) as amount'))
                    ->groupBy('status')
                    ->get(),
                'booking_status' => $applyTenantScope(AcademyBooking::query())
                    ->select('status', DB::raw('COUNT(*) as count'))
                    ->groupBy('status')
                    ->get(),
            ],
        ]);
    }
}
