<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('media', function (Blueprint $t) {
            $t->id();
            $t->foreignUlid('message_id')->constrained('messages')->cascadeOnDelete();
            $t->enum('kind', ['image','video','audio','document','sticker']);
            $t->string('storage_disk', 32)->default('local');
            $t->string('storage_path', 255);
            $t->string('mime', 100);
            $t->unsignedBigInteger('size_bytes');
            $t->char('sha256', 64)->nullable();
            $t->string('wa_media_id', 64)->nullable();
            $t->timestamp('wa_url_expiry_at')->nullable();
            $t->timestamps();

            $t->unique('message_id');
        });
    }
    public function down(): void { Schema::dropIfExists('media'); }
};
