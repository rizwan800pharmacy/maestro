<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('social_post_variants', function (Blueprint $table): void {
            $table->json('regional_targeting')->nullable();
            $table->boolean('instagram_global_acknowledged')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('social_post_variants', function (Blueprint $table): void {
            $table->dropColumn(['regional_targeting', 'instagram_global_acknowledged']);
        });
    }
};
