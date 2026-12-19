<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'per_page' => 'nullable'
        ]);

        $tenantId = (int) ($request->user()?->tenant_id ?? 0);
        $isSuperAdmin = !empty($request->user()?->is_super_admin);

        $q = Department::query()
            ->withoutGlobalScope('tenant')
            ->when(!$isSuperAdmin && $tenantId > 0, fn ($query) => $query->where('tenant_id', $tenantId))
            ->withCount(['conversations'])
            ->where('is_active', 1) // Frontend always shows active records only
            ;

        $records = $q->paginate($validated['per_page'] ?? 1000);
        return $records->through(function (Department $d) {
            return $d->toArray();
        });

    }
}
