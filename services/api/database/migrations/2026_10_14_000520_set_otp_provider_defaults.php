<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $setting = DB::table('platform_settings')->where('group', 'notifications')->where('key', 'providers')->first();
        $providers = $setting ? (array) json_decode($setting->value, true) : [];
        $providers['sms'] = ['provider' => 'twilio', 'credential_reference' => 'env:TWILIO_*'];
        DB::table('platform_settings')->updateOrInsert(
            ['group' => 'notifications', 'key' => 'providers'],
            ['value' => json_encode($providers), 'created_at' => $setting?->created_at ?? now(), 'updated_at' => now()]
        );
    }

    public function down(): void
    {
        $setting = DB::table('platform_settings')->where('group', 'notifications')->where('key', 'providers')->first();
        if (! $setting) {
            return;
        }
        $providers = (array) json_decode($setting->value, true);
        $providers['sms'] = ['provider' => null, 'credential_reference' => null];
        DB::table('platform_settings')->where('id', $setting->id)->update(['value' => json_encode($providers), 'updated_at' => now()]);
    }
};
