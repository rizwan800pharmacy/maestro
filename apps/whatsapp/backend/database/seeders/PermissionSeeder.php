<?php

namespace Database\Seeders;

use App\Services\Auth\PermissionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $rows = [];
        foreach (PermissionService::catalog() as $permission => $meta) {
            $rows[] = [
                'code' => $permission,
                'module' => $meta['module'] ?? null,
                'description' => $meta['description'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('rbac_permissions')->upsert(
            $rows,
            ['code'],
            ['module', 'description', 'updated_at']
        );
    }
}

