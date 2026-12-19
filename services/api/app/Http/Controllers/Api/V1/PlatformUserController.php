<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PlatformUserController extends Controller
{
    private const ROLES = ['platform_admin', 'platform_viewer', 'platform_accounts', 'platform_assistant'];

    public function index(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('organization');
        $memberships = $organization->memberships()->with('user')->latest()->get();

        return response()->json(['data' => $memberships->map(fn (Membership $membership) => $this->resource($membership))->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:32'],
            'password' => ['required', 'string', 'min:10', 'max:255'],
            'role' => ['required', Rule::in(self::ROLES)],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
        $organization = $request->attributes->get('organization');

        $membership = DB::transaction(function () use ($validated, $organization): Membership {
            $user = User::create([
                'name' => $validated['name'],
                'email' => strtolower($validated['email']),
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'email_verified_at' => now(),
            ]);

            return $organization->memberships()->create([
                'user_id' => $user->id,
                'role_key' => $validated['role'],
                'status' => $validated['status'] ?? 'active',
            ])->load('user');
        });

        return response()->json(['data' => $this->resource($membership)], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $organization = $request->attributes->get('organization');
        $membership = $organization->memberships()->where('user_id', $user->id)->firstOrFail();
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'password' => ['nullable', 'string', 'min:10', 'max:255'],
            'role' => ['sometimes', 'required', Rule::in(self::ROLES)],
            'status' => ['sometimes', 'required', Rule::in(['active', 'inactive'])],
        ]);

        if ($request->user()->is($user) && (($validated['status'] ?? 'active') !== 'active' || (($validated['role'] ?? $membership->role_key) !== 'platform_admin'))) {
            return response()->json(['message' => 'You cannot deactivate or remove your own administrator access.'], 422);
        }

        DB::transaction(function () use ($validated, $membership, $user): void {
            $userChanges = [];
            foreach (['name', 'phone', 'password'] as $field) {
                if (array_key_exists($field, $validated) && ($field !== 'password' || $validated[$field])) {
                    $userChanges[$field] = $validated[$field];
                }
            }
            $user->update($userChanges);
            $membership->update([
                'role_key' => $validated['role'] ?? $membership->role_key,
                'status' => $validated['status'] ?? $membership->status,
            ]);
        });

        return response()->json(['data' => $this->resource($membership->fresh('user'))]);
    }

    private function resource(Membership $membership): array
    {
        return [
            'id' => $membership->user->public_id,
            'name' => $membership->user->name,
            'email' => $membership->user->email,
            'phone' => $membership->user->phone,
            'role' => $membership->role_key,
            'status' => $membership->status,
            'permissions' => $membership->permissionKeys(),
            'created_at' => $membership->created_at,
        ];
    }
}
