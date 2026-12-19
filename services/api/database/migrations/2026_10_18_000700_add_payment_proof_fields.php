<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('payment_intents', function (Blueprint $table): void {
            $table->string('proof_url', 1000)->nullable();
            $table->string('proof_name', 255)->nullable();
            $table->string('proof_type', 120)->nullable();
            $table->timestampTz('proof_uploaded_at')->nullable();
            $table->text('proof_note')->nullable();
        });
        $setting = DB::table('platform_settings')->where(['group' => 'payments', 'key' => 'methods'])->first();
        if ($setting) {
            $value = is_string($setting->value) ? json_decode($setting->value, true) : $setting->value;
            $value['methods'] = collect($value['methods'] ?? [])->map(function (array $method): array {
                return [...$method, 'proof_required' => $method['proof_required'] ?? in_array($method['key'] ?? '', ['manual', 'bank_transfer', 'cash'], true), 'instructions' => $method['instructions'] ?? null];
            })->values()->all();
            DB::table('platform_settings')->where('id', $setting->id)->update(['value' => json_encode($value), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::table('payment_intents', function (Blueprint $table): void {
            $table->dropColumn(['proof_url', 'proof_name', 'proof_type', 'proof_uploaded_at', 'proof_note']);
        });
    }
};
