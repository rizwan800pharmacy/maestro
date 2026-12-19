<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('department_id')->nullable()->constrained()->nullOnDelete()->after('id');
            $t->enum('presence', ['online','away','offline'])->default('offline')->after('password');
            $t->unsignedSmallInteger('capacity_limit')->default(5)->after('presence');
            $t->boolean('is_supervisor')->default(false)->after('capacity_limit');
            $t->timestamp('last_seen_at')->nullable()->after('is_supervisor');
        });
    }
    public function down(): void {
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('department_id');
            $t->dropColumn(['presence','capacity_limit','is_supervisor','last_seen_at']);
        });
    }
};
