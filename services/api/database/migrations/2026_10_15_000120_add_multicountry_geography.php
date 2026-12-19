<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouses', fn (Blueprint $table) => $table->string('country', 2)->default('AE')->after('name'));
        Schema::table('customer_requirements', fn (Blueprint $table) => $table->string('country', 2)->default('AE')->after('title'));
        $now = now();
        $groups = [
            'country' => ['ae' => 'United Arab Emirates', 'sa' => 'Saudi Arabia', 'om' => 'Oman', 'bh' => 'Bahrain', 'qa' => 'Qatar', 'kw' => 'Kuwait', 'in' => 'India', 'pk' => 'Pakistan', 'gb' => 'United Kingdom', 'us' => 'United States'],
            'city' => ['ae__dubai' => 'Dubai', 'ae__abu_dhabi' => 'Abu Dhabi', 'ae__sharjah' => 'Sharjah', 'ae__ajman' => 'Ajman', 'ae__al_ain' => 'Al Ain', 'ae__ras_al_khaimah' => 'Ras Al Khaimah', 'ae__fujairah' => 'Fujairah', 'sa__riyadh' => 'Riyadh', 'sa__jeddah' => 'Jeddah', 'sa__dammam' => 'Dammam', 'om__muscat' => 'Muscat', 'om__sohar' => 'Sohar', 'bh__manama' => 'Manama', 'qa__doha' => 'Doha', 'kw__kuwait_city' => 'Kuwait City', 'in__mumbai' => 'Mumbai', 'in__delhi' => 'Delhi', 'pk__karachi' => 'Karachi', 'pk__lahore' => 'Lahore', 'gb__london' => 'London', 'us__new_york' => 'New York', 'us__los_angeles' => 'Los Angeles'],
        ];
        foreach ($groups as $group => $options) {
            foreach ($options as $key => $label) {
                DB::table('warehouse_options')->updateOrInsert(['group' => $group, 'key' => $key], ['public_id' => (string) str()->ulid(), 'label' => $label, 'active' => true, 'sort_order' => array_search($key, array_keys($options), true), 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
        DB::table('warehouse_options')->whereIn('group', ['country', 'city'])->delete();
        Schema::table('customer_requirements', fn (Blueprint $table) => $table->dropColumn('country'));
        Schema::table('warehouses', fn (Blueprint $table) => $table->dropColumn('country'));
    }
};
