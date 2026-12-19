<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $setting = DB::table('platform_settings')->where('group', 'features')->where('key', 'flags')->first();
        $flags = $setting ? (array) json_decode($setting->value, true) : [];
        $flags['demo_mode'] = true;

        DB::table('platform_settings')->updateOrInsert(
            ['group' => 'features', 'key' => 'flags'],
            ['value' => json_encode($flags), 'created_at' => $setting?->created_at ?? now(), 'updated_at' => now()]
        );
    }

    public function down(): void
    {
        $setting = DB::table('platform_settings')->where('group', 'features')->where('key', 'flags')->first();
        if (! $setting) {
            return;
        }
        $flags = (array) json_decode($setting->value, true);
        unset($flags['demo_mode']);
        DB::table('platform_settings')->where('id', $setting->id)->update(['value' => json_encode($flags), 'updated_at' => now()]);
    }
};
