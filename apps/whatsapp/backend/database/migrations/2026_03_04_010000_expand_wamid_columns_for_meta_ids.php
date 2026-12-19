<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('messages') && Schema::hasColumn('messages', 'wamid')) {
            DB::statement('ALTER TABLE messages MODIFY COLUMN wamid VARCHAR(191) NULL');
        }

        if (Schema::hasTable('webhook_events') && Schema::hasColumn('webhook_events', 'wamid')) {
            DB::statement('ALTER TABLE webhook_events MODIFY COLUMN wamid VARCHAR(191) NULL');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('messages') && Schema::hasColumn('messages', 'wamid')) {
            DB::statement('ALTER TABLE messages MODIFY COLUMN wamid VARCHAR(64) NULL');
        }

        if (Schema::hasTable('webhook_events') && Schema::hasColumn('webhook_events', 'wamid')) {
            DB::statement('ALTER TABLE webhook_events MODIFY COLUMN wamid VARCHAR(64) NULL');
        }
    }
};

