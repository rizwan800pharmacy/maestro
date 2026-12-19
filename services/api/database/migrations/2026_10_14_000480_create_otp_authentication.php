<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 32)->nullable()->unique()->after('email');
            $table->string('email')->nullable()->change();
        });
        Schema::create('otp_challenges', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('purpose', 24);
            $table->string('channel', 16);
            $table->string('identifier');
            $table->string('code_hash');
            $table->jsonb('payload')->default('{}');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestampTz('expires_at');
            $table->timestampTz('consumed_at')->nullable();
            $table->timestamps();
            $table->index(['identifier', 'purpose', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otp_challenges');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('phone'));
    }
};
