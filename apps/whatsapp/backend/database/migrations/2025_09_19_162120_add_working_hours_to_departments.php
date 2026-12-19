<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            if (! Schema::hasColumn('departments', 'timezone')) {
                $table->string('timezone', 64)->default('Asia/Dubai');
            }
            if (! Schema::hasColumn('departments', 'working_hours')) {
                $table->json('working_hours')->nullable();
            }
            if (! Schema::hasColumn('departments', 'closures')) {
                $table->json('closures')->nullable();
            }
        });
    }
    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropColumn(['timezone','working_hours','closures']);
        });
    }
};
