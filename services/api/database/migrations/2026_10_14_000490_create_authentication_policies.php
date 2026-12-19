<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('platform_settings')->insert([
            'group' => 'authentication', 'key' => 'clients',
            'value' => json_encode([
                'web' => ['password_login' => false, 'password_signup' => false, 'otp_login' => true, 'otp_signup' => true, 'otp_email' => true, 'otp_phone' => true],
                'mobile' => ['password_login' => false, 'password_signup' => false, 'otp_login' => true, 'otp_signup' => true, 'otp_email' => true, 'otp_phone' => true],
            ]),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('platform_settings')->where('group', 'authentication')->where('key', 'clients')->delete();
    }
};
