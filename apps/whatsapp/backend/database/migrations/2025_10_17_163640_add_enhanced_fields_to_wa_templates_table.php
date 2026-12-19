<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('wa_templates', function (Blueprint $table) {
            if (! Schema::hasColumn('wa_templates', 'meta_id')) {
                $table->string('meta_id')->nullable()->after('template');
            }
            if (! Schema::hasColumn('wa_templates', 'parameter_format')) {
                $table->enum('parameter_format', ['named', 'positional'])->default('positional')->after('meta_id');
            }
            if (! Schema::hasColumn('wa_templates', 'header_type')) {
                $table->enum('header_type', ['TEXT', 'IMAGE', 'DOCUMENT', 'VIDEO'])->nullable()->after('parameter_format');
            }
            if (! Schema::hasColumn('wa_templates', 'header_text')) {
                $table->text('header_text')->nullable()->after('header_type');
            }
            if (! Schema::hasColumn('wa_templates', 'body_text')) {
                $table->text('body_text')->nullable()->after('header_text');
            }
            if (! Schema::hasColumn('wa_templates', 'footer_text')) {
                $table->string('footer_text', 60)->nullable()->after('body_text');
            }
            if (! Schema::hasColumn('wa_templates', 'buttons')) {
                $table->json('buttons')->nullable()->after('footer_text');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wa_templates', function (Blueprint $table) {
            // Remove the added columns
            $table->dropColumn([
                'meta_id',
                'parameter_format',
                'header_type',
                'header_text',
                'body_text',
                'footer_text',
                'buttons'
            ]);
        });
    }
};
