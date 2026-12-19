<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('messages') || !Schema::hasColumn('messages', 'type')) {
            return;
        }

        DB::statement("
            ALTER TABLE messages
            MODIFY type ENUM(
                'text',
                'image',
                'video',
                'audio',
                'document',
                'interactive',
                'location',
                'contact',
                'contacts',
                'template',
                'system',
                'sticker',
                'note',
                'resolve',
                'assignment',
                'transfer',
                'initiate'
            ) NOT NULL
        ");
    }

    public function down(): void
    {
        if (!Schema::hasTable('messages') || !Schema::hasColumn('messages', 'type')) {
            return;
        }

        DB::statement("
            ALTER TABLE messages
            MODIFY type ENUM(
                'text',
                'image',
                'video',
                'audio',
                'document',
                'interactive',
                'location',
                'contact',
                'template',
                'system'
            ) NOT NULL
        ");
    }
};

