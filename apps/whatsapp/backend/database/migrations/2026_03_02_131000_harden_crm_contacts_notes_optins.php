<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            if (!Schema::hasColumn('contacts', 'owner_user_id')) {
                $table->unsignedBigInteger('owner_user_id')->nullable()->after('tenant_id');
                $table->index('owner_user_id');
            }
            if (!Schema::hasColumn('contacts', 'source_id')) {
                $table->string('source_id')->nullable()->after('owner_user_id');
            }
            if (!Schema::hasColumn('contacts', 'status')) {
                $table->string('status', 64)->nullable()->after('source_id');
            }
            if (!Schema::hasColumn('contacts', 'language')) {
                $table->string('language', 16)->nullable()->after('status');
            }

            $table->index(['tenant_id', 'wa_id'], 'contacts_tenant_wa_idx');
            $table->index(['tenant_id', 'phone_e164'], 'contacts_tenant_phone_idx');
        });

        if (DB::getDriverName() === 'mysql') {
            Schema::table('contacts', function (Blueprint $table) {
                try {
                    $table->dropUnique('contacts_wa_id_unique');
                } catch (\Throwable $e) {
                }
                try {
                    $table->dropUnique('contacts_phone_e164_unique');
                } catch (\Throwable $e) {
                }
                try {
                    $table->unique(['tenant_id', 'wa_id'], 'contacts_tenant_wa_unique');
                } catch (\Throwable $e) {
                }
                try {
                    $table->unique(['tenant_id', 'phone_e164'], 'contacts_tenant_phone_unique');
                } catch (\Throwable $e) {
                }
            });
        }

        Schema::table('contact_notes', function (Blueprint $table) {
            $table->index(['tenant_id', 'contact_id'], 'contact_notes_tenant_contact_idx');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE contact_opt_ins
                MODIFY channel ENUM('whatsapp','website','app','ivr','sms','email','in_person','click_to_chat') NOT NULL
            ");
        }

        Schema::table('contact_opt_ins', function (Blueprint $table) {
            if (!Schema::hasColumn('contact_opt_ins', 'opt_in_at')) {
                $table->timestamp('opt_in_at')->nullable()->after('consented_at');
            }
            if (!Schema::hasColumn('contact_opt_ins', 'opt_out_at')) {
                $table->timestamp('opt_out_at')->nullable()->after('opt_in_at');
            }
            if (!Schema::hasColumn('contact_opt_ins', 'consent_meta_json')) {
                $table->json('consent_meta_json')->nullable()->after('source_ref');
            }

            $table->index(['tenant_id', 'contact_id'], 'contact_opt_ins_tenant_contact_idx');
        });
    }

    public function down(): void
    {
        Schema::table('contact_opt_ins', function (Blueprint $table) {
            try {
                $table->dropIndex('contact_opt_ins_tenant_contact_idx');
            } catch (\Throwable $e) {
            }
            if (Schema::hasColumn('contact_opt_ins', 'consent_meta_json')) {
                $table->dropColumn('consent_meta_json');
            }
            if (Schema::hasColumn('contact_opt_ins', 'opt_out_at')) {
                $table->dropColumn('opt_out_at');
            }
            if (Schema::hasColumn('contact_opt_ins', 'opt_in_at')) {
                $table->dropColumn('opt_in_at');
            }
        });

        Schema::table('contact_notes', function (Blueprint $table) {
            try {
                $table->dropIndex('contact_notes_tenant_contact_idx');
            } catch (\Throwable $e) {
            }
        });

        Schema::table('contacts', function (Blueprint $table) {
            try {
                $table->dropIndex('contacts_tenant_wa_idx');
            } catch (\Throwable $e) {
            }
            try {
                $table->dropIndex('contacts_tenant_phone_idx');
            } catch (\Throwable $e) {
            }
            try {
                $table->dropUnique('contacts_tenant_wa_unique');
            } catch (\Throwable $e) {
            }
            try {
                $table->dropUnique('contacts_tenant_phone_unique');
            } catch (\Throwable $e) {
            }
            if (Schema::hasColumn('contacts', 'language')) {
                $table->dropColumn('language');
            }
            if (Schema::hasColumn('contacts', 'status')) {
                $table->dropColumn('status');
            }
            if (Schema::hasColumn('contacts', 'source_id')) {
                $table->dropColumn('source_id');
            }
            if (Schema::hasColumn('contacts', 'owner_user_id')) {
                $table->dropColumn('owner_user_id');
            }
        });
    }
};
