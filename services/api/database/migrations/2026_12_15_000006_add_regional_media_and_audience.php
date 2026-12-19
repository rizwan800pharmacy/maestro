<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('marketing_campaign_regional_contents', function (Blueprint $t): void { $t->json('target_cities')->nullable(); $t->json('target_locales')->nullable(); });
        Schema::table('social_post_variants', function (Blueprint $t): void { $t->string('instagram_container_id')->nullable(); });
    }
    public function down(): void {
        Schema::table('social_post_variants', fn (Blueprint $t) => $t->dropColumn('instagram_container_id'));
        Schema::table('marketing_campaign_regional_contents', fn (Blueprint $t) => $t->dropColumn(['target_cities','target_locales']));
    }
};
