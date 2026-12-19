<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuickReply;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\Tenancy\TenantContext;

class QuickRepliesController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext
    ) {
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

    public function index(Request $r)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($r);
        $dept = $r->query('department_id');

        $q = QuickReply::query()
            ->withoutGlobalScope('tenant')
            ->when(!$isSuperAdmin && $tenantId > 0, fn ($query) => $query->where('tenant_id', $tenantId))
            ->orderBy('title');

        if (is_numeric((string) $dept)) {
            $deptId = (int) $dept;
            $q->where(function ($qq) use ($deptId) {
                $qq->whereNull('department_id')->orWhere('department_id', $deptId);
            });
        }

        return $q->get();
    }
    public function store(Request $r)
    {
        $tenantId = (int) ($r->user()?->tenant_id ?: $this->tenantContext->tenantId() ?: 0);
        $data = $r->validate([
            'title' => 'required|string|max:120',
            'content' => 'required|string',
            'department_id' => [
                'nullable',
                Rule::exists('departments', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
        ]);
        $data['created_by'] = $r->user()?->id;
        return QuickReply::create($data);
    }
    public function update(Request $r, QuickReply $quick_reply)
    {
        $tenantId = (int) ($r->user()?->tenant_id ?: $this->tenantContext->tenantId() ?: 0);
        $data = $r->validate([
            'title' => 'sometimes|string|max:120',
            'content' => 'sometimes|string',
            'department_id' => [
                'nullable',
                Rule::exists('departments', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
        ]);
        $quick_reply->update($data);
        return $quick_reply;
    }
    public function destroy(QuickReply $quick_reply)
    {
        $quick_reply->delete();
        return ['ok' => true];
    }
}
