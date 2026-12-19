<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('linkedin_oauth_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('client_id', 120);
            $table->text('client_secret');
            $table->timestamps();
        });
        Schema::table('social_accounts', function (Blueprint $table) {
            $table->text('oauth_access_token')->nullable();
            $table->timestampTz('oauth_token_expires_at')->nullable();
        });
    }
    public function down(): void {
        Schema::table('social_accounts', fn (Blueprint $table) => $table->dropColumn(['oauth_access_token', 'oauth_token_expires_at']));
        Schema::dropIfExists('linkedin_oauth_settings');
    }
};
