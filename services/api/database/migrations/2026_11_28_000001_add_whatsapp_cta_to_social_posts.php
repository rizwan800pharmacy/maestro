<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('social_posts', function (Blueprint $table): void {
            $table->boolean('whatsapp_cta_enabled')->default(false)->after('title');
            $table->string('whatsapp_cta_label', 80)->nullable()->after('whatsapp_cta_enabled');
            $table->text('whatsapp_cta_message')->nullable()->after('whatsapp_cta_label');
            $table->string('whatsapp_cta_phone', 40)->nullable()->after('whatsapp_cta_message');
        });
    }

    public function down(): void
    {
        Schema::table('social_posts', function (Blueprint $table): void {
            $table->dropColumn(['whatsapp_cta_enabled', 'whatsapp_cta_label', 'whatsapp_cta_message', 'whatsapp_cta_phone']);
        });
    }
};
