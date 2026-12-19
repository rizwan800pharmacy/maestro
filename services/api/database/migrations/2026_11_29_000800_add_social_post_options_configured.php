<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('social_posts', fn (Blueprint $table) => $table->boolean('options_configured')->default(false));
        DB::table('social_posts')->where(function ($q) {
            $q->where('whatsapp_cta_enabled', true)->orWhereNotNull('whatsapp_cta_message')->orWhereNotNull('whatsapp_cta_phone')
                ->orWhereExists(fn ($sub) => $sub->selectRaw('1')->from('social_post_variants')->whereColumn('social_post_variants.social_post_id', 'social_posts.id')->whereNotNull('social_post_variants.link_url'));
        })->update(['options_configured' => true]);
    }
    public function down(): void { Schema::table('social_posts', fn (Blueprint $table) => $table->dropColumn('options_configured')); }
};
