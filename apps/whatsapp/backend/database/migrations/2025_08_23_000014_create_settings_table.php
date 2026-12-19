<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('settings', function (Blueprint $t) {
            $t->id(); // keep single row (id=1)
            $t->string('wa_phone_number_id', 64)->nullable();
            $t->text('wa_access_token')->nullable();
            $t->string('wa_app_secret', 128)->nullable();
            $t->string('wa_verify_token', 128)->nullable();
            $t->string('business_display_name', 191)->nullable();
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('settings'); }
};
