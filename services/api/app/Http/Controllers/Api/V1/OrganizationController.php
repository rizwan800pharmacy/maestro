<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrganizationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $memberships = $request->user()->memberships()->where('status', 'active')->with('organization')->get();

        return response()->json(['data' => $memberships->map(fn ($membership) => [
            'id' => $membership->organization->public_id,
            'name' => $membership->organization->name,
            'type' => $membership->organization->type,
            'status' => $membership->organization->status,
            'role' => $membership->role_key,
            'permissions' => $membership->permissionKeys(),
        ])->values()]);
    }

    public function members(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('organization');
        $members = $organization->memberships()->with('user')->orderBy('id')->get();

        return response()->json(['data' => $members->map(fn ($membership) => [
            'user_id' => $membership->user->public_id,
            'name' => $membership->user->name,
            'email' => $membership->user->email,
            'role' => $membership->role_key,
            'status' => $membership->status,
        ])->values()]);
    }

    public function storeMember(Request $request): JsonResponse
    {
        [$organization] = $this->teamContext($request);
        $role = $organization->type === 'supplier' ? 'supplier_member' : 'customer_member';
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:255'], 'role' => ['nullable', Rule::in([$role])]]);
        $email = strtolower($data['email']);
        $user = User::query()->where('email', $email)->first();
        if (!$user) $user = User::create(['name' => $data['name'], 'email' => $email, 'password' => \Illuminate\Support\Str::random(40), 'locale' => 'en', 'timezone' => 'Asia/Dubai']);
        $membership = Membership::firstOrCreate(['organization_id' => $organization->id, 'user_id' => $user->id], ['role_key' => $data['role'] ?? $role, 'status' => 'invited']);
        if ($membership->status === 'inactive') $membership->update(['status' => 'invited', 'role_key' => $data['role'] ?? $role]);
        return response()->json(['data' => ['user_id' => $user->public_id, 'name' => $user->name, 'email' => $user->email, 'role' => $membership->role_key, 'status' => $membership->status]], 201);
    }

    public function updateMember(Request $request, string $user): JsonResponse
    {
        [$organization, $manager] = $this->teamContext($request);
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'inactive', 'invited'])], 'role' => ['nullable', Rule::in([$organization->type === 'supplier' ? 'supplier_member' : 'customer_member'])]]);
        $membership = $organization->memberships()->whereHas('user', fn ($query) => $query->where('public_id', $user))->firstOrFail();
        abort_if($membership->user_id === $manager->user_id && $data['status'] !== 'active', 422, 'You cannot deactivate your own membership.');
        $membership->update(['status' => $data['status'], 'role_key' => $data['role'] ?? $membership->role_key]);
        return response()->json(['data' => ['user_id' => $user, 'status' => $membership->status, 'role' => $membership->role_key]]);
    }

    private function teamContext(Request $request): array
    {
        $membership = $request->user()->memberships()->where('status', 'active')->with('organization')->get()->first(fn ($item) => $item->hasPermission('organization.team.manage'));
        abort_unless($membership, 403, 'Only an organization owner can manage team members.');
        return [$membership->organization, $membership];
    }
}
