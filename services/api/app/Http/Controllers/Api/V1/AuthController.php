<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Organization;
use App\Models\User;
use App\Services\AuthenticationPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function configuration(Request $request, AuthenticationPolicy $policies): JsonResponse
    {
        $client = $request->validate(['client' => ['sometimes', 'in:web,mobile']])['client'] ?? 'web';

        return response()->json(['data' => ['client' => $client, 'customer' => $policies->for($client)]]);
    }

    public function register(RegisterRequest $request, AuthenticationPolicy $policies): JsonResponse
    {
        abort_unless($policies->for($request->input('client', 'web'))['password_signup'] ?? false, 403, 'Password signup is disabled for this application.');
        [$user, $organization] = DB::transaction(function () use ($request): array {
            $user = User::create([
                'name' => (string) $request->string('name'), 'email' => strtolower((string) $request->string('email')),
                'phone' => '+'.preg_replace('/\D+/', '', (string) $request->string('phone')),
                'password' => (string) $request->string('password'), 'locale' => $request->input('locale', 'en'),
                'timezone' => $request->input('timezone', 'Asia/Dubai'), 'country' => strtoupper((string) $request->string('country')), 'city' => (string) $request->string('city'),
            ]);
            $organization = Organization::create(['name' => (string) $request->string('company_name'), 'type' => 'customer', 'status' => 'active']);
            $organization->memberships()->create(['user_id' => $user->id, 'status' => 'active', 'role_key' => 'customer_owner']);

            return [$user, $organization];
        });

        return response()->json(['data' => $this->sessionData($user, $organization, $request->input('device_name', 'api-client'))], 201);
    }

    public function login(LoginRequest $request, AuthenticationPolicy $policies): JsonResponse
    {
        $credentials = $request->validated();
        $user = User::where('email', strtolower($credentials['email']))->first();
        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => ['The provided credentials are incorrect.']]);
        }
        $membership = $user->memberships()->where('status', 'active')->with('organization')->first();
        if ($membership?->organization?->type === 'customer' && ! ($policies->for($request->input('client', 'web'))['password_login'] ?? false)) {
            throw ValidationException::withMessages(['email' => ['Password login is disabled for customer accounts in this application.']]);
        }

        return response()->json(['data' => $this->sessionData($user, $membership?->organization, $request->input('device_name', 'api-client'))]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('memberships.organization');

        return response()->json(['data' => $this->userData($user)]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['data' => ['revoked' => true]]);
    }

    private function sessionData(User $user, ?Organization $organization, string $deviceName): array
    {
        return ['user' => $this->userData($user), 'organization' => $organization ? ['id' => $organization->public_id, 'name' => $organization->name, 'type' => $organization->type] : null,
            'access_token' => $user->createToken($deviceName, ['account:read'])->plainTextToken, 'token_type' => 'Bearer'];
    }

    private function userData(User $user): array
    {
        return ['id' => $user->public_id, 'name' => $user->name, 'email' => $user->email, 'locale' => $user->locale, 'timezone' => $user->timezone,
            'memberships' => $user->relationLoaded('memberships') ? $user->memberships->map(fn ($membership) => ['organization_id' => $membership->organization->public_id, 'organization_name' => $membership->organization->name, 'role' => $membership->role_key, 'status' => $membership->status])->values() : []];
    }
}
