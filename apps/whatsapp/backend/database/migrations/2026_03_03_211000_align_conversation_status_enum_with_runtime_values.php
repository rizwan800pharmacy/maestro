<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('conversations') || !Schema::hasColumn('conversations', 'status')) {
            return;
        }

        DB::statement("
            ALTER TABLE conversations
            MODIFY status ENUM(
                'open',
                'pending',
                'waiting_customer',
                'closed',
                'resolve',
                'awaiting',
                'onhold'
            ) NOT NULL DEFAULT 'open'
        ");
    }

    public function down(): void
    {
        if (!Schema::hasTable('conversations') || !Schema::hasColumn('conversations', 'status')) {
            return;
        }

        DB::statement("
            ALTER TABLE conversations
            MODIFY status ENUM(
                'open',
                'pending',
                'waiting_customer',
                'closed'
            ) NOT NULL DEFAULT 'open'
        ");
    }
};

