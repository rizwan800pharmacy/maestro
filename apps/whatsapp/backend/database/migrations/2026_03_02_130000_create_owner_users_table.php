<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('owner_users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_super_admin')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        if (Schema::hasTable('users')) {
            $superAdmins = DB::table('users')
                ->where('is_super_admin', 1)
                ->select('name', 'email', 'password', 'remember_token', 'created_at', 'updated_at')
                ->get();

            foreach ($superAdmins as $superAdmin) {
                DB::table('owner_users')->updateOrInsert(
                    ['email' => $superAdmin->email],
                    [
                        'name' => $superAdmin->name,
                        'password' => $superAdmin->password,
                        'is_active' => 1,
                        'is_super_admin' => 1,
                        'remember_token' => $superAdmin->remember_token,
                        'created_at' => $superAdmin->created_at ?? now(),
                        'updated_at' => $superAdmin->updated_at ?? now(),
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_users');
    }
};
