<?php

namespace App\Services\Tenancy;

use App\Models\SaasTenant;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class TenantDatabaseManager
{
    public function configureForTenant(SaasTenant $tenant): void
    {
        if ($tenant->db_mode !== 'dedicated') {
            return;
        }

        if (!$tenant->db_host || !$tenant->db_name || !$tenant->db_user) {
            return;
        }

        $base = Config::get('database.connections.mysql');
        $password = $this->resolvePassword($tenant->db_password_enc);

        $conn = array_merge($base, [
            'host' => $tenant->db_host,
            'port' => (int) ($tenant->db_port ?: ($base['port'] ?? 3306)),
            'database' => $tenant->db_name,
            'username' => $tenant->db_user,
            'password' => $password,
        ]);

        if (is_array($tenant->db_options)) {
            $conn['options'] = array_merge($base['options'] ?? [], $tenant->db_options);
        }

        Config::set('database.connections.tenant', $conn);
        DB::purge('tenant');
        DB::reconnect('tenant');
    }

    private function resolvePassword(?string $dbPasswordEnc): string
    {
        if (!$dbPasswordEnc) {
            return '';
        }

        try {
            return (string) Crypt::decryptString($dbPasswordEnc);
        } catch (\Throwable $e) {
            // Backward-compatible fallback for plain-text existing rows.
            return (string) $dbPasswordEnc;
        }
    }
}
