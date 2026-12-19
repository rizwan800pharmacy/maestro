<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(): void { Schema::table('departments', function (Blueprint $table) { $table->unsignedBigInteger('logisti_ai_agent_id')->nullable()->after('is_dummy'); }); } public function down(): void { Schema::table('departments', fn (Blueprint $table) => $table->dropColumn('logisti_ai_agent_id')); } };
