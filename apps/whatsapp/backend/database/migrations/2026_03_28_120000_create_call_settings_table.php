<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('call_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->boolean('enabled')->default(false);
            $table->string('provider', 32)->default('aircall');
            $table->string('aircall_account_id', 64)->nullable();
            $table->string('aircall_number_id', 64)->nullable();
            $table->string('api_base_url', 255)->nullable();
            $table->text('api_token_enc')->nullable();
            $table->text('webhook_secret_enc')->nullable();
            $table->json('settings_json')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'provider'], 'call_settings_tenant_provider_uniq');
            $table->index(['provider', 'enabled'], 'call_settings_provider_enabled_idx');
            $table->index(['provider', 'aircall_account_id'], 'call_settings_provider_account_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_settings');
    }
};

