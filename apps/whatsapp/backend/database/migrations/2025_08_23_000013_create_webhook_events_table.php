<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('webhook_events', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->string('event_type', 64);
            $t->string('wamid', 64)->nullable();
            $t->string('from_wa', 32)->nullable();
            $t->json('payload');
            $t->boolean('signature_valid')->default(false);
            $t->boolean('processed')->default(false);
            $t->timestamp('processed_at')->nullable();
            $t->text('error')->nullable();
            $t->timestamp('created_at')->useCurrent();

            $t->index(['processed','created_at']);
            $t->index(['wamid']);
        });
    }
    public function down(): void { Schema::dropIfExists('webhook_events'); }
};
