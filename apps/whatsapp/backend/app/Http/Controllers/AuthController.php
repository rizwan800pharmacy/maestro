<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\SaasTenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // SPA: CSRF cookie is handled by GET /sanctum/csrf-cookie (no code needed here)

    public function login(Request $request)
    {
        $data = $request->validate([
            'email'    => ['required','email'],
            'password' => ['required','string'],
            'remember' => ['nullable','boolean'],
        ]);

        // LOGISTI is the central identity provider. Keep a local shadow user
        // for WhatsApp-only permissions and the panel session, never a second
        // independently managed password.
        $identityUrl = rtrim((string) config('services.logisti.identity_url'), '/');
        $identityResponse = $identityUrl === '' ? null : Http::withOptions(['allow_redirects' => false])->timeout(8)->post($identityUrl.'/api/v1/auth/login', [
            'email' => $data['email'], 'password' => $data['password'],
            'client' => 'web', 'device_name' => 'whatsapp-support-panel',
        ]);

        if ($identityResponse?->successful() && $identityResponse->json('data.user.id') && $identityResponse->json('data.access_token')) {
            $identity = $identityResponse->json('data.user', []);
            $identityDetails = Http::withOptions(['allow_redirects' => false])->timeout(8)
                ->withToken($identityResponse->json('data.access_token'))
                ->get($identityUrl.'/api/v1/me');
            $memberships = $identityDetails->json('data.memberships', []);
            $isPlatformAdmin = $identityDetails->successful() && collect($memberships)->contains(fn ($membership) => ($membership['role'] ?? null) === 'platform_admin' && ($membership['status'] ?? null) === 'active');
            $local = User::where('email', strtolower($data['email']))->first();
            if (! $isPlatformAdmin && ! $local) {
                throw ValidationException::withMessages(['email' => 'This account does not have support access.']);
            }
            $tenantId = SaasTenant::query()
                ->where('is_default', true)
                ->orWhere('slug', 'default')
                ->orderByDesc('is_default')
                ->value('id');
            if (! $local) {
                $local = User::create(['email' => strtolower($data['email']), 'name' => $identity['name'] ?? $data['email'], 'password' => Hash::make(Str::random(48)), 'tenant_id' => $tenantId, 'is_admin' => true, 'is_super_admin' => true, 'presence' => 'online']);
            }
            Auth::login($local, (bool) ($data['remember'] ?? false));
        } elseif (! Auth::attempt(['email' => $data['email'], 'password' => $data['password']], $data['remember'] ?? false)) {
            throw ValidationException::withMessages(['email' => 'The provided credentials are incorrect.']);
        }

        $request->session()->regenerate();
    
    
            $updated = User::where('id', auth()->user()->id)->update([
                'presence' => 'online', 'last_seen_at' => now()
            ]);

        return response()->json([
            'ok'   => true,
            'user' => $request->user(),
        ]);
    }

    public function me(Request $request)
    {
        return response()->json($request->user());
    }

    public function updateAvatar(Request $request)
    {
        $data = $request->validate([
            'avatar' => ['required', 'image', 'max:5120'],
        ]);

        $user = $request->user();

        if (!empty($user->avatar_path)) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $path = $request->file('avatar')->store('avatars/agents', 'public');
        $user->avatar_path = $path;
        $user->save();

        return response()->json($user->fresh());
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['nullable', 'string', 'required_with:password'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'personal_bridge_enabled' => ['sometimes', 'boolean'],
            'personal_bridge_start_time' => ['nullable', 'date_format:H:i'],
            'personal_bridge_end_time' => ['nullable', 'date_format:H:i'],
        ]);

        if (!empty($data['password'])) {
            if (!Hash::check((string) $data['current_password'], (string) $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => ['Current password is incorrect.'],
                ]);
            }
            $user->password = $data['password'];
        }

        $user->name = $data['name'];
        $user->email = $data['email'];

        if ($user->personal_number) {
            $bridgeEnabled = (bool) ($data['personal_bridge_enabled'] ?? false);
            $startTime = $data['personal_bridge_start_time'] ?? null;
            $endTime = $data['personal_bridge_end_time'] ?? null;

            if ($bridgeEnabled && (empty($startTime) || empty($endTime))) {
                throw ValidationException::withMessages([
                    'personal_bridge_start_time' => ['Start and end time are required when personal bridge timing is enabled.'],
                ]);
            }

            if (!empty($startTime) && !empty($endTime) && $startTime === $endTime) {
                throw ValidationException::withMessages([
                    'personal_bridge_end_time' => ['End time must be different from start time.'],
                ]);
            }

            $user->personal_bridge_enabled = $bridgeEnabled;
            $user->personal_bridge_start_time = $bridgeEnabled ? $startTime : null;
            $user->personal_bridge_end_time = $bridgeEnabled ? $endTime : null;
        } else {
            $user->personal_bridge_enabled = false;
            $user->personal_bridge_start_time = null;
            $user->personal_bridge_end_time = null;
        }

        $user->save();

        return response()->json($user->fresh());
    }

    public function logout(Request $request)
    {
    
    
            $updated = User::where('id', auth()->user()->id)->update([
                'presence' => 'offline'
            ]);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['ok' => true]);
    }

    // OPTIONAL: personal-access token login for mobile/Postman (not needed for SPA)
    public function token(Request $request)
    {
        $data = $request->validate([
            'email'    => ['required','email'],
            'password' => ['required','string'],
            'device'   => ['required','string','max:100'],
        ]);

        if (! Auth::attempt(['email' => $data['email'], 'password' => $data['password']])) {
            throw ValidationException::withMessages(['email' => 'Invalid credentials']);
        }

        $user  = $request->user();
        $token = $user->createToken($data['device'])->plainTextToken;

        return response()->json(['token' => $token]);
    }

    public function status(Request $request)
    {
        $data = $request->validate([
            'presence' => 'required|string'
        ]);

        try {
            $updated = User::where('id', auth()->user()->id)->update([
                'presence' => $data['presence']
            ]);

            return response()->json([
                'success' => $updated
            ]);
        } catch (\Throwable $th) {
            //throw $th;
            return response()->json([
                'success' => false,
                'message' => $th->getMessage()
            ], 500);
        }
    }
}
