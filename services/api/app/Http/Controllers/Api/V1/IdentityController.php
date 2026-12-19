<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\IdentityAuthorizationCode;
use App\Models\IdentityClient;
use App\Models\IdentityClientGrant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class IdentityController extends Controller
{
    public function authorize(Request $request): JsonResponse
    {
        $data = $request->validate([
            'client_id' => ['required', 'string', 'max:80'],
            'redirect_uri' => ['required', 'url', 'max:2048'],
            'organization_id' => ['nullable', 'string', 'max:26'],
            'scope' => ['nullable', 'string', 'max:500'],
        ]);
        $client = $this->client($data['client_id']);
        abort_unless(in_array($data['redirect_uri'], $client->redirect_uris ?? [], true), 400, 'The redirect URI is not registered for this application.');
        $membership = $request->user()->memberships()->where('status', 'active')->with('organization')->when($data['organization_id'] ?? null, fn ($query, $organizationId) => $query->whereHas('organization', fn ($organization) => $organization->where('public_id', $organizationId)))->first();
        abort_unless($membership?->organization?->status === 'active', 403, 'No active organization access is available for this application.');
        $scopes = $this->scopes($client, $data['scope'] ?? null);
        $grant = IdentityClientGrant::query()->where('identity_client_id', $client->id)->where('user_id', $request->user()->id)->where('organization_id', $membership->organization_id)->where('status', 'active')->first();
        abort_unless($grant, 403, 'This user has not been granted access to the selected application.');
        $scopes = array_values(array_intersect($scopes, $grant->scopes ?: $client->scopes));
        abort_if($scopes === [], 403, 'No permitted identity scopes are available.');

        $plainCode = Str::random(96);
        IdentityAuthorizationCode::create([
            'code_hash' => hash('sha512', $plainCode),
            'identity_client_id' => $client->id,
            'user_id' => $request->user()->id,
            'organization_id' => $membership->organization_id,
            'redirect_uri' => $data['redirect_uri'],
            'scopes' => $scopes,
            'expires_at' => now()->addMinutes(5),
        ]);

        return response()->json(['data' => ['code' => $plainCode, 'expires_in' => 300, 'client_id' => $client->key, 'organization_id' => $membership->organization->public_id]]);
    }

    public function token(Request $request): JsonResponse
    {
        $data = $request->validate([
            'grant_type' => ['required', Rule::in(['authorization_code'])],
            'client_id' => ['required', 'string', 'max:80'],
            'client_secret' => ['required', 'string', 'max:500'],
            'code' => ['required', 'string', 'size:96'],
            'redirect_uri' => ['required', 'url', 'max:2048'],
            'device_name' => ['sometimes', 'string', 'max:120'],
        ]);
        $client = $this->client($data['client_id']);
        abort_unless($client->secret_hash && Hash::check($data['client_secret'], $client->secret_hash), 401, 'The client credentials are invalid.');
        $authorization = IdentityAuthorizationCode::query()->with(['user', 'organization'])->where('code_hash', hash('sha512', $data['code']))->where('identity_client_id', $client->id)->lockForUpdate()->first();
        abort_unless($authorization && ! $authorization->consumed_at && $authorization->expires_at->isFuture() && hash_equals($authorization->redirect_uri, $data['redirect_uri']), 400, 'The authorization code is invalid or expired.');
        $authorization->update(['consumed_at' => now()]);
        $abilities = array_values(array_unique([...($authorization->scopes ?: ['identity:read']), 'identity:client:'.$client->key]));
        if ($authorization->organization) {
            $abilities[] = 'organization:'.$authorization->organization->public_id;
        }
        $token = $authorization->user->createToken($data['device_name'] ?? $client->key, $abilities);

        return response()->json(['data' => ['access_token' => $token->plainTextToken, 'token_type' => 'Bearer', 'expires_in' => null, 'client_id' => $client->key, 'organization' => $authorization->organization ? ['id' => $authorization->organization->public_id, 'name' => $authorization->organization->name, 'type' => $authorization->organization->type] : null, 'user' => $this->user($authorization->user)]]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => ['user' => $this->user($request->user()), 'organizations' => $request->user()->memberships()->where('status', 'active')->with('organization')->get()->map(fn ($membership) => ['id' => $membership->organization->public_id, 'name' => $membership->organization->name, 'type' => $membership->organization->type, 'role' => $membership->role_key, 'permissions' => $membership->permissionKeys()])->values()]]);
    }

    private function client(string $key): IdentityClient
    {
        return IdentityClient::query()->where('key', $key)->where('active', true)->firstOrFail();
    }

    private function scopes(IdentityClient $client, ?string $requested): array
    {
        $allowed = array_values(array_filter($client->scopes ?: ['identity:read']));
        if (! $requested) {
            return $allowed;
        }
        $requestedScopes = array_values(array_filter(preg_split('/\s+/', trim($requested)) ?: []));
        abort_unless(count(array_diff($requestedScopes, $allowed)) === 0, 400, 'The requested identity scope is not allowed for this application.');

        return $requestedScopes;
    }

    private function user($user): array
    {
        return ['id' => $user->public_id, 'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'locale' => $user->locale, 'timezone' => $user->timezone];
    }
}
