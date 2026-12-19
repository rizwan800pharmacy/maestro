<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AgentsController extends Controller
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

    private function assertUniqueBridgeNumber(?string $number, int $tenantId, ?int $ignoreId = null): void {
        if (!$number) return;
        $digits = ltrim($number, '+');
        $exists = User::query()->withoutGlobalScope('tenant')->where('tenant_id', $tenantId)
            ->whereIn('mobile_number', [$digits, '+'.$digits])->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))->exists();
        if ($exists) throw \Illuminate\Validation\ValidationException::withMessages(['mobile_number' => 'This phone number is already assigned to an agent.']);
    }

    public function index(Request $request)
    {
        $keyword  = $request->query('search');
        $perPage = (int) $request->query('per_page', 50);
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);

        $q = User::query()
            ->select('id', 'name', 'email', 'avatar_path', 'is_admin', 'department_id', 'presence', 'capacity_limit', 'speaks_arabic', 'personal_number', 'mobile_number', 'is_super_admin')
            ->when($keyword != "", function ($q) use ($keyword) {
                $q->where(function ($inner) use ($keyword) {
                    $inner->where('name', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('email', 'LIKE', '%' . $keyword . '%');
                });
            })
            ->when($tenantId > 0, fn ($q) => $q->where('tenant_id', $tenantId))
            ->orderBy('id');

        return $q->paginate($perPage);
    }
    public function store(Request $r)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($r);
        if ($r->filled('mobile_number')) $r->merge(['mobile_number'=>'+'.ltrim(trim((string)$r->mobile_number), '+')]);
        $data = $r->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'department_id' => 'nullable|exists:departments,id',
            'is_supervisor' => 'nullable|boolean',
            'is_admin' => 'nullable|boolean',
            'capacity_limit' => 'integer|min:0|max:100',
            'speaks_arabic' => 'sometimes|boolean',
            'personal_number' => 'nullable|boolean',
            'mobile_number' => [
                'required_if:personal_number,1',
                'nullable',
                'string',
                'max:30',
                'regex:/^\+?[0-9]{7,15}$/',
                Rule::unique('users', 'mobile_number')->where(function ($query) use ($tenantId) {
                    if ($tenantId > 0) {
                        $query->where('tenant_id', $tenantId);
                    }
                    return $query;
                }),
            ],
            'avatar' => 'nullable|image|max:5120',
        ]);

        $this->assertUniqueBridgeNumber($data['mobile_number'] ?? null, $tenantId);
        if (($data['is_admin'] ?? false) && !auth()->user()->is_admin) {
            $data['is_admin'] = 0;
        }

        $data['password'] = bcrypt($data['password']);

        $department = Department::query()
            ->when($tenantId > 0, fn ($q) => $q->where('tenant_id', $tenantId))
            ->find($data['department_id'] ?? null);

        if (!empty($data['department_id']) && !$department) {
            abort(404, 'Department not found for current tenant.');
        }

        if( $department && $department->is_dummy) {
            $defaultDept = Department::query()
                ->when($tenantId > 0, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('is_dummy',0)->where('is_active',1)->where('is_default')->first();
            if($defaultDept) {
                $data['department_id'] = $defaultDept->id;
            } else {
                $data['department_id'] = null;
            }
        }

        if ($tenantId > 0) {
            $data['tenant_id'] = $tenantId;
        }
        $data['personal_number'] = (bool) ($data['personal_number'] ?? false);
        if (!$data['personal_number']) {
            $data['mobile_number'] = null;
            $data['personal_bridge_enabled'] = false;
            $data['personal_bridge_start_time'] = null;
            $data['personal_bridge_end_time'] = null;
        }
        unset($data['avatar']);
    
        $u = new User();
        $u->fill($data);
        // $u->password = bcrypt($data['password']);
        $u->presence = 'offline';
        if ($r->hasFile('avatar')) {
            $u->avatar_path = $r->file('avatar')->store('avatars/agents', 'public');
        }
        $u->save();
        return $u->only(['id', 'name', 'email', 'avatar_path', 'avatar_url', 'department_id', 'is_supervisor', 'is_admin', 'capacity_limit', 'speaks_arabic', 'personal_number', 'mobile_number', 'presence', 'is_super_admin']);
    }

    public function update(Request $r, User $user)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($r);
        if ($r->filled('mobile_number')) $r->merge(['mobile_number'=>'+'.ltrim(trim((string)$r->mobile_number), '+')]);
        if ($tenantId > 0 && (int) $user->tenant_id !== $tenantId) {
            abort(404);
        }

        $data = $r->validate([
            'name' => 'sometimes|string',
            'email' => ['sometimes', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'sometimes|nullable|string|min:8',
            'department_id' => 'nullable|exists:departments,id',
            'is_supervisor' => 'nullable|boolean',
            'is_admin' => 'nullable|boolean',
            'capacity_limit' => 'integer|min:0|max:100',
            'speaks_arabic' => 'sometimes|boolean',
            'personal_number' => 'nullable|boolean',
            'mobile_number' => [
                'required_if:personal_number,1',
                'nullable',
                'string',
                'max:30',
                'regex:/^\+?[0-9]{7,15}$/',
                Rule::unique('users', 'mobile_number')
                    ->ignore($user->id)
                    ->where(function ($query) use ($tenantId) {
                        if ($tenantId > 0) {
                            $query->where('tenant_id', $tenantId);
                        }
                        return $query;
                    }),
            ],
            'presence' => ['sometimes', Rule::in(['offline', 'online'])],
            'avatar' => 'nullable|image|max:5120',
        ]);
    
        $this->assertUniqueBridgeNumber($data['mobile_number'] ?? null, $tenantId, $user->id);
        $department = Department::query()
            ->when($tenantId > 0, fn ($q) => $q->where('tenant_id', $tenantId))
            ->find($data['department_id'] ?? null);
        if (!empty($data['department_id']) && !$department) {
            abort(404, 'Department not found for current tenant.');
        }
        if( $department && $department->is_dummy) {
            throw new \Illuminate\Validation\ValidationException(
                \Illuminate\Support\Facades\Validator::make([], []),
                response()->json(['message' => 'Cannot assign user to a dummy department.'], 422)
            );
        }
    
        if (!empty($data['password'])) $user->password = bcrypt($data['password']);
        unset($data['password']);
        if (array_key_exists('personal_number', $data)) {
            $data['personal_number'] = (bool) $data['personal_number'];
            if (!$data['personal_number']) {
                $data['mobile_number'] = null;
                $data['personal_bridge_enabled'] = false;
                $data['personal_bridge_start_time'] = null;
                $data['personal_bridge_end_time'] = null;
            }
        }
        unset($data['avatar']);
        if ($r->hasFile('avatar')) {
            if (!empty($user->avatar_path)) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $data['avatar_path'] = $r->file('avatar')->store('avatars/agents', 'public');
        }
        $user->update($data);
        return $user->only(['id', 'name', 'email', 'avatar_path', 'avatar_url', 'department_id', 'is_admin', 'capacity_limit', 'speaks_arabic', 'personal_number', 'mobile_number', 'presence', 'is_super_admin']);
    }

    public function destroy(User $user)
    {
        $request = request();
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);
        if ($tenantId > 0 && (int) $user->tenant_id !== $tenantId) {
            abort(404);
        }

        $user->delete();
        return ['ok' => true];
    }
}
