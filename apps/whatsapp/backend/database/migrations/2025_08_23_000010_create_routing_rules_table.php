<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('routing_rules', function (Blueprint $t) {
            $t->id();
            $t->string('route_key', 64)->unique(); // e.g. ROUTE_ORDERS
            $t->foreignId('department_id')->constrained()->cascadeOnDelete();
            $t->string('description', 191)->nullable();
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('routing_rules'); }
};
