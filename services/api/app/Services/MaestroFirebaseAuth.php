<?php
namespace App\Services;

use Google\Auth\Credentials\ServiceAccountCredentials;

class MaestroFirebaseAuth
{
    public function credentials(): array
    {
        $path = config('services.maestro_firebase.credentials');
        if (! is_string($path) || ! is_readable($path)) throw new \RuntimeException('Firebase service account is not configured.');
        $account = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (empty($account['project_id'])) throw new \RuntimeException('Firebase project ID is missing.');
        $auth = new ServiceAccountCredentials('https://www.googleapis.com/auth/firebase.messaging', $account);
        $token = $auth->fetchAuthToken()['access_token'] ?? null;
        if (! $token) throw new \RuntimeException('Unable to authenticate with Firebase.');
        return ['project_id' => $account['project_id'], 'access_token' => $token];
    }
}
