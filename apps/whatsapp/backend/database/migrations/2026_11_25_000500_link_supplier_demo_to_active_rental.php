<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('contacts')->where('source_id', 'logisti-demo-supplier-northern')->update(['wa_id' => '971502222222', 'phone_e164' => '+971502222222', 'name' => 'Omar Khalid', 'lastname' => 'GulfSpace Warehousing LLC']);
    }

    public function down(): void
    {
        DB::table('contacts')->where('source_id', 'logisti-demo-supplier-northern')->update(['wa_id' => '971552570361', 'phone_e164' => '+971552570361', 'name' => 'Omar Al Mansoori', 'lastname' => 'Northern Emirates Storage FZE']);
    }
};
