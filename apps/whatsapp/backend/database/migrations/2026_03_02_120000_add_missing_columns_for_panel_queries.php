<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            if (!Schema::hasColumn('conversations', 'onhold_at')) {
                $table->timestamp('onhold_at')->nullable()->after('last_menu_sent_at');
            }
            if (!Schema::hasColumn('conversations', 'onhold_reason')) {
                $table->string('onhold_reason', 191)->nullable()->after('onhold_at');
            }
            if (!Schema::hasColumn('conversations', 'onhold_details')) {
                $table->text('onhold_details')->nullable()->after('onhold_reason');
            }
        });

        Schema::table('wa_templates', function (Blueprint $table) {
            if (!Schema::hasColumn('wa_templates', 'placeholders')) {
                $table->unsignedInteger('placeholders')->nullable()->after('status');
            }
            if (!Schema::hasColumn('wa_templates', 'button_params')) {
                $table->json('button_params')->nullable()->after('template');
            }
            if (!Schema::hasColumn('wa_templates', 'input_map')) {
                $table->json('input_map')->nullable()->after('parameter_format');
            }
            if (!Schema::hasColumn('wa_templates', 'core_json')) {
                $table->json('core_json')->nullable()->after('input_map');
            }
            if (!Schema::hasColumn('wa_templates', 'parameter_format')) {
                $table->enum('parameter_format', ['named', 'positional'])->default('positional')->after('meta_id');
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('conversations', 'onhold_details')) {
            Schema::table('conversations', function (Blueprint $table) {
                $table->dropColumn('onhold_details');
            });
        }
        if (Schema::hasColumn('conversations', 'onhold_reason')) {
            Schema::table('conversations', function (Blueprint $table) {
                $table->dropColumn('onhold_reason');
            });
        }
        if (Schema::hasColumn('conversations', 'onhold_at')) {
            Schema::table('conversations', function (Blueprint $table) {
                $table->dropColumn('onhold_at');
            });
        }

        if (Schema::hasColumn('wa_templates', 'core_json')) {
            Schema::table('wa_templates', function (Blueprint $table) {
                $table->dropColumn('core_json');
            });
        }
        if (Schema::hasColumn('wa_templates', 'input_map')) {
            Schema::table('wa_templates', function (Blueprint $table) {
                $table->dropColumn('input_map');
            });
        }
        if (Schema::hasColumn('wa_templates', 'button_params')) {
            Schema::table('wa_templates', function (Blueprint $table) {
                $table->dropColumn('button_params');
            });
        }
        if (Schema::hasColumn('wa_templates', 'placeholders')) {
            Schema::table('wa_templates', function (Blueprint $table) {
                $table->dropColumn('placeholders');
            });
        }
    }
};
