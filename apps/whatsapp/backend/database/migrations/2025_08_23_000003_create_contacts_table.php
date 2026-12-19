<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('contacts', function (Blueprint $t) {
            $t->id();
            $t->string('wa_id', 32)->unique();       // E.164/MSISDN
            $t->string('phone_e164', 32)->unique();
            $t->string('name', 191)->nullable();
            $t->char('locale', 5)->default('en');
            $t->json('labels')->nullable();
            $t->boolean('blocked')->default(false);
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('contacts'); }
};
