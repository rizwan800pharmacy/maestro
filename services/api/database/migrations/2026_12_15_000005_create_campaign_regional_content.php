<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('marketing_markets', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 2)->unique();
            $table->string('name');
            $table->string('currency', 3);
            $table->string('timezone');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        $now = now();
        foreach ([['AE','United Arab Emirates','AED','Asia/Dubai'],['SA','Saudi Arabia','SAR','Asia/Riyadh'],['QA','Qatar','QAR','Asia/Qatar'],['OM','Oman','OMR','Asia/Muscat'],['KW','Kuwait','KWD','Asia/Kuwait'],['BH','Bahrain','BHD','Asia/Bahrain']] as [$code,$name,$currency,$timezone]) {
            DB::table('marketing_markets')->insert(['code'=>$code,'name'=>$name,'currency'=>$currency,'timezone'=>$timezone,'active'=>true,'created_at'=>$now,'updated_at'=>$now]);
        }
        Schema::create('marketing_campaign_regional_contents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->constrained('marketing_campaigns')->cascadeOnDelete();
            $table->foreignId('market_id')->nullable()->constrained('marketing_markets')->restrictOnDelete();
            $table->string('language', 10);
            $table->string('headline')->nullable();
            $table->text('description')->nullable();
            $table->text('caption');
            $table->text('hashtags')->nullable();
            $table->string('call_to_action')->nullable();
            $table->string('landing_url', 2048)->nullable();
            $table->foreignId('media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->timestampTz('scheduled_at')->nullable();
            $table->string('timezone');
            $table->string('currency', 3)->nullable();
            $table->timestamps();
        });
        Schema::table('social_posts', function (Blueprint $table): void {
            $table->foreignId('regional_content_id')->nullable()->constrained('marketing_campaign_regional_contents')->nullOnDelete();
        });
        Schema::table('social_accounts', function (Blueprint $table): void {
            $table->json('market_codes')->nullable();
            $table->boolean('is_global')->default(true);
            $table->string('default_language', 10)->nullable();
            $table->string('default_currency', 3)->nullable();
            $table->string('default_timezone')->nullable();
        });
    }
    public function down(): void
    {
        Schema::table('social_accounts', fn (Blueprint $table) => $table->dropColumn(['market_codes','is_global','default_language','default_currency','default_timezone']));
        Schema::table('social_posts', fn (Blueprint $table) => $table->dropConstrainedForeignId('regional_content_id'));
        Schema::dropIfExists('marketing_campaign_regional_contents');
        Schema::dropIfExists('marketing_markets');
    }
};
