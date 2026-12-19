<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identity_clients', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('key', 80)->unique();
            $table->string('name');
            $table->string('secret_hash')->nullable();
            $table->jsonb('redirect_uris')->default('[]');
            $table->jsonb('scopes')->default('["identity:read"]');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('identity_client_grants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('identity_client_id')->constrained('identity_clients')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('status', 16)->default('active');
            $table->jsonb('scopes')->default('["identity:read"]');
            $table->timestamps();
            $table->unique(['identity_client_id', 'user_id', 'organization_id'], 'identity_client_user_org_unique');
            $table->index(['user_id', 'status']);
        });

        Schema::create('identity_authorization_codes', function (Blueprint $table): void {
            $table->id();
            $table->string('code_hash', 128)->unique();
            $table->foreignId('identity_client_id')->constrained('identity_clients')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
            $table->text('redirect_uri');
            $table->jsonb('scopes')->default('["identity:read"]');
            $table->timestampTz('expires_at');
            $table->timestampTz('consumed_at')->nullable();
            $table->timestamps();
            $table->index(['identity_client_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('identity_authorization_codes');
        Schema::dropIfExists('identity_client_grants');
        Schema::dropIfExists('identity_clients');
    }
};
