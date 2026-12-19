<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            if (!Schema::hasColumn('contacts', 'lastname')) {
                $table->string('lastname', 191)->nullable()->after('name');
            }
        });

        Schema::table('conversation_pins', function (Blueprint $table) {
            if (!Schema::hasColumn('conversation_pins', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('conversation_id');
            }
        });

        Schema::table('message_pins', function (Blueprint $table) {
            if (!Schema::hasColumn('message_pins', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('message_id');
            }
        });

        Schema::table('conversations', function (Blueprint $table) {
            if (!Schema::hasColumn('conversations', 'resolution_code')) {
                $table->string('resolution_code')->nullable()->after('updated_at');
            }
            if (!Schema::hasColumn('conversations', 'resolution_summary')) {
                $table->text('resolution_summary')->nullable()->after('resolution_code');
            }
            if (!Schema::hasColumn('conversations', 'resolved_at')) {
                $table->timestamp('resolved_at')->nullable()->after('resolution_summary');
            }
            if (!Schema::hasColumn('conversations', 'resolved_from_dept_id')) {
                $table->unsignedBigInteger('resolved_from_dept_id')->nullable()->after('resolved_at');
            }
            if (!Schema::hasColumn('conversations', 'last_timeout_reply_at')) {
                $table->timestamp('last_timeout_reply_at')->nullable()->after('last_agent_reply_at');
            }
        });

        Schema::table('departments', function (Blueprint $table) {
            if (!Schema::hasColumn('departments', 'is_default')) {
                $table->integer('is_default')->default(0)->after('closures');
            }
            if (!Schema::hasColumn('departments', 'is_dummy')) {
                $table->boolean('is_dummy')->default(false)->after('department_heads');
            }
        });

        Schema::table('media', function (Blueprint $table) {
            if (!Schema::hasColumn('media', 'direction')) {
                $table->enum('direction', ['in', 'out'])->default('in')->after('message_id');
            }
        });

        Schema::table('messages', function (Blueprint $table) {
            if (!Schema::hasColumn('messages', 'whatsapp_timestamp')) {
                $table->dateTime('whatsapp_timestamp')->nullable()->after('created_at');
            }
            if (!Schema::hasColumn('messages', 'notified')) {
                $table->tinyInteger('notified')->default(0)->after('updated_at');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'is_admin')) {
                $table->boolean('is_admin')->default(false)->after('department_id');
            }
            if (!Schema::hasColumn('users', 'is_super_admin')) {
                $table->boolean('is_super_admin')->default(false)->after('is_admin');
            }
            if (!Schema::hasColumn('users', 'mode')) {
                $table->enum('mode', ['in', 'out', 'both'])->default('both')->after('is_super_admin');
            }
        });
    }

    public function down(): void
    {
        // Down migration intentionally omitted for safety in shared/dev DBs.
    }
};
