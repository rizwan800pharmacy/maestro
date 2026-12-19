<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(): void { if (! Schema::hasColumn('automation_workflows', 'department_keys')) Schema::table('automation_workflows', fn (Blueprint $table) => $table->json('department_keys')->nullable()->after('definition')); } public function down(): void { if (Schema::hasColumn('automation_workflows', 'department_keys')) Schema::table('automation_workflows', fn (Blueprint $table) => $table->dropColumn('department_keys')); } };
