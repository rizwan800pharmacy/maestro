<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(): void { if (!Schema::hasColumn('departments','logisti_workflow_slug')) Schema::table('departments', fn(Blueprint $table)=>$table->string('logisti_workflow_slug')->nullable()->after('logisti_ai_agent_id')); } public function down(): void { if (Schema::hasColumn('departments','logisti_workflow_slug')) Schema::table('departments', fn(Blueprint $table)=>$table->dropColumn('logisti_workflow_slug')); } };
