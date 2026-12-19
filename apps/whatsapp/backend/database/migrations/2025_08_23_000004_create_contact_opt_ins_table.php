<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('contact_opt_ins', function (Blueprint $t) {
            $t->id();
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->enum('channel', ['website','app','ivr','sms','email','in_person','click_to_chat']);
            $t->text('consent_text');
            $t->timestamp('consented_at');
            $t->string('source_ref', 191)->nullable();
            $t->timestamps();
            $t->unique(['contact_id','channel','consented_at']);
        });
    }
    public function down(): void { Schema::dropIfExists('contact_opt_ins'); }
};
