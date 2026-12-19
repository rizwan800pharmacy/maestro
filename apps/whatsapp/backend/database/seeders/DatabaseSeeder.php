<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            DepartmentSeeder::class,
            UserSeeder::class,
            RoutingRuleSeeder::class,
            TenantBusinessSetupSeeder::class,
            TenantQuickRepliesSeeder::class,
            TenantCrmDemoDataSeeder::class,
            AfaBusinessPlatformSeeder::class,
            DemoTenantAssetsSeeder::class,
        ]);
    }
}
