<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('platform_settings')->updateOrInsert(
            ['group' => 'payments', 'key' => 'methods'],
            ['value' => json_encode(['methods' => [
                ['key' => 'demo_gateway', 'label' => 'Demo payment', 'enabled' => true],
                ['key' => 'manual', 'label' => 'Bank transfer / manual confirmation', 'enabled' => true],
                ['key' => 'stripe', 'label' => 'Card payment', 'enabled' => false],
                ['key' => 'checkout_com', 'label' => 'Checkout.com', 'enabled' => false],
            ]]), 'updated_at' => now(), 'created_at' => now()]
        );
    }

    public function down(): void
    {
        DB::table('platform_settings')->where(['group' => 'payments', 'key' => 'methods'])->delete();
    }
};
