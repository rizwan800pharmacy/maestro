<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('warehouse_share_links', function (Blueprint $table): void {
            $table->id();
            $table->string('token_hash', 64)->unique();
            $table->string('external_key', 190)->unique();
            $table->json('warehouse_ids');
            $table->string('lead_id', 50)->nullable()->index();
            $table->unsignedInteger('visit_count')->default(0);
            $table->timestampTz('last_visited_at')->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->timestamps();
        });
        Schema::create('warehouse_share_visits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('warehouse_share_link_id')->constrained('warehouse_share_links')->cascadeOnDelete();
            $table->string('warehouse_public_id', 50)->nullable();
            $table->timestampTz('created_at');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('warehouse_share_visits');
        Schema::dropIfExists('warehouse_share_links');
    }
};
