<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('contacts')->where('source_id', 'logisti-demo-customer-maya')->update(['wa_id' => '971501111111', 'phone_e164' => '+971501111111']);
        DB::table('contacts')->where('source_id', 'logisti-demo-supplier-northern')->update(['wa_id' => '971552570361', 'phone_e164' => '+971552570361']);
    }

    public function down(): void
    {
        DB::table('contacts')->where('source_id', 'logisti-demo-customer-maya')->update(['wa_id' => '971501234567', 'phone_e164' => '+971501234567']);
        DB::table('contacts')->where('source_id', 'logisti-demo-supplier-northern')->update(['wa_id' => '971552345678', 'phone_e164' => '+971552345678']);
    }
};
