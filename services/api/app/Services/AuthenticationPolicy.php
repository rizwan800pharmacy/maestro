<?php

namespace App\Services;

use App\Models\PlatformSetting;

class AuthenticationPolicy
{
    public function for(string $client): array
    {
        $clients = PlatformSetting::query()->where('group', 'authentication')->where('key', 'clients')->first()?->value ?? [];

        return $clients[$client] ?? $clients['web'] ?? ['password_login' => false, 'password_signup' => false, 'otp_login' => true, 'otp_signup' => true, 'otp_email' => true, 'otp_phone' => false];
    }
}
