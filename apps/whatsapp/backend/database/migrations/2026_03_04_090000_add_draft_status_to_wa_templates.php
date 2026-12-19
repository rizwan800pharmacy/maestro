<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('wa_templates') || !Schema::hasColumn('wa_templates', 'status')) {
            return;
        }

        DB::statement("ALTER TABLE wa_templates MODIFY COLUMN status ENUM('approved','rejected','pending','draft') NOT NULL DEFAULT 'pending'");
    }

    public function down(): void
    {
        if (!Schema::hasTable('wa_templates') || !Schema::hasColumn('wa_templates', 'status')) {
            return;
        }

        DB::statement("ALTER TABLE wa_templates MODIFY COLUMN status ENUM('approved','rejected','pending') NOT NULL DEFAULT 'pending'");
    }
};

