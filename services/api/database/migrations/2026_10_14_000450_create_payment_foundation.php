<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_intents', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->string('idempotency_key', 190)->unique();
            $table->string('provider', 40);
            $table->string('provider_reference')->nullable()->unique();
            $table->decimal('amount', 14, 2);
            $table->string('currency', 3);
            $table->string('status', 32)->default('pending');
            $table->jsonb('metadata')->default('{}');
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['booking_id', 'status']);
        });
        Schema::create('payment_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_intent_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->string('source', 32);
            $table->string('provider_event_id')->nullable()->unique();
            $table->jsonb('payload')->default('{}');
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('created_at')->useCurrent();
        });
        $now = now();
        DB::table('permissions')->insert(['key' => 'finance.manage', 'name' => 'Manage payment operations', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('role_permissions')->insert(['role_key' => 'platform_admin', 'permission_key' => 'finance.manage']);
    }

    public function down(): void
    {
        DB::table('role_permissions')->where('permission_key', 'finance.manage')->delete();
        DB::table('permissions')->where('key', 'finance.manage')->delete();
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('payment_intents');
    }
};
