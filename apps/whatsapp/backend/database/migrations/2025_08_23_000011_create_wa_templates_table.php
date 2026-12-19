<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('wa_templates', function (Blueprint $t) {
            $t->id();
            $t->string('name', 191);
            $t->char('language', 5);
            $t->enum('category', ['utility','marketing','authentication']);
            $t->enum('status', ['approved','rejected','pending'])->default('pending');
            $t->json('components');
            $t->timestamp('last_synced_at')->nullable();
            $t->timestamps();
        	$t->text('template');

            $t->unique(['name','language']);
            $t->index(['category','status']);
        });
    }
    public function down(): void { Schema::dropIfExists('wa_templates'); }
};
