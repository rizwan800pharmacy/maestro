<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DepartmentsController extends Controller
{
    public function index(Request $request)
    {
        // $keyword  = $request->query('search');
        // $perPage = (int) $request->query('per_page', 10);

        // $q = Department::query()
        //     ->when($keyword != "", function ($q) use ($keyword) {
        //         $q->where('name', 'LIKE', '%' . $keyword . '%');
        //     })
        //     ->orderBy('name');

        // return $q->paginate($perPage);

        $keyword  = $request->query('search');
        $perPage  = (int) $request->query('per_page', 10);

        $tenantId = (int) ($request->user()?->tenant_id ?? 0);
        $isSuperAdmin = !empty($request->user()?->is_super_admin);

        $departments = Department::query()
            ->withoutGlobalScope('tenant')
            ->when(!$isSuperAdmin && $tenantId > 0, fn ($q) => $q->where('tenant_id', $tenantId))
            ->when($keyword, fn($q) => $q->where('name', 'LIKE', "%{$keyword}%"))
            ->orderBy('name')
            ->paginate($perPage);

        // Collect all department head user IDs in one go
        $allHeadIds = $departments->pluck('department_heads')
            ->filter()
            ->flatMap(function ($heads) {
                if (is_array($heads)) {
                    return $heads;
                }
                if (is_string($heads) && $heads !== '') {
                    return json_decode($heads, true) ?? [];
                }
                return [];
            })
            ->unique()
            ->values();

        // Fetch all users only once (optimized, no per-row queries)
        $users = User::query()
            ->when(!$isSuperAdmin && $tenantId > 0, fn ($q) => $q->where('tenant_id', $tenantId))
            ->whereIn('id', $allHeadIds)
            ->get(['id', 'name', 'email', 'presence', 'is_supervisor', 'is_admin', 'mode']);

        // Map users to departments
        $departments->getCollection()->transform(function ($department) use ($users) {
            $headIds = $department->department_heads ?? [];
            if (is_string($headIds) && $headIds !== '') {
                $headIds = json_decode($headIds, true) ?? [];
            }
            if (!is_array($headIds)) {
                $headIds = [];
            }

            $department->department_heads = $users->whereIn('id', $headIds)->values();
            return $department;
        });

        return $departments;
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'name'          => 'required|string|unique:departments,slug|max:120',
            'slug'          => 'required|string|unique:departments,slug',
            'description'   => 'nullable|string',
            'is_active'     => 'nullable|boolean',
            'department_heads' => 'nullable|array',
            'department_heads.*' => 'integer|exists:users,id',
            'is_dummy'     => 'nullable|boolean',
            'logisti_ai_agent_id' => 'nullable|integer',
            'logisti_workflow_slug' => 'nullable|string|max:160',
            'timezone' => 'nullable|string|max:80',
            'working_hours' => 'nullable|array',
        ]);

        return Department::create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'description' => $data['description'] ?? null,
            'is_active' => isset($data['is_active']) ? boolval($data['is_active']) : false,
            'department_heads' => $data['department_heads'] ?? [],
            'is_dummy' => isset($data['is_dummy']) ? boolval($data['is_dummy']) : false,
            'logisti_ai_agent_id' => $data['logisti_ai_agent_id'] ?? null,
            'logisti_workflow_slug' => $data['logisti_workflow_slug'] ?? null,
            'timezone' => $data['timezone'] ?? 'Asia/Dubai',
            'working_hours' => $data['working_hours'] ?? [],
        ]);
    }

    public function update(Request $r, Department $department)
    {
        $data = $r->validate([
            'name'          => 'required|string|max:120|unique:departments,name,' . $department->id,
            'slug'          => 'required|string|max:120|unique:departments,slug,' . $department->id,
            'description'   => 'nullable|string',
            'is_active'     => 'required|boolean',
            'department_heads' => 'nullable|array',
            'department_heads.*' => 'integer|exists:users,id',
            'is_dummy'     => 'nullable|boolean',
            'logisti_ai_agent_id' => 'nullable|integer',
            'logisti_workflow_slug' => 'nullable|string|max:160',
            'timezone' => 'nullable|string|max:80',
            'working_hours' => 'nullable|array',
        ]);

        $department->update([
            'name'          => $data['name'],
            'slug'          => in_array($department->slug, ['emergency','sales','fine-inquiry','accounts-payments','general-inquiry','promotions-offers'], true) ? $department->slug : Str::slug($data['name']),
            'description'   => $data['description'] ?? null,
            'is_active'     => isset($data['is_active']) ? boolval($data['is_active']) : false,
            'department_heads' => $data['department_heads'] ?? [],
            'is_dummy' => isset($data['is_dummy']) ? boolval($data['is_dummy']) : false,
            'logisti_ai_agent_id' => $data['logisti_ai_agent_id'] ?? null,
            'logisti_workflow_slug' => $data['logisti_workflow_slug'] ?? null,
            'timezone' => $data['timezone'] ?? $department->timezone ?? 'Asia/Dubai',
            'working_hours' => $data['working_hours'] ?? [],
        ]);

        return $department;
    }

    public function destroy(Department $department)
    {
        $department->delete();
        return response()->json(['ok' => true]);
    }
}
