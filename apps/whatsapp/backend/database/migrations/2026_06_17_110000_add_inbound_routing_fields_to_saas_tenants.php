<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saas_tenants', function (Blueprint $table) {
            if (!Schema::hasColumn('saas_tenants', 'inbound_keywords_text')) {
                $table->text('inbound_keywords_text')->nullable()->after('wa_access_token');
            }
            if (!Schema::hasColumn('saas_tenants', 'inbound_route_priority')) {
                $table->unsignedSmallInteger('inbound_route_priority')->default(0)->after('inbound_keywords_text');
            }
            if (!Schema::hasColumn('saas_tenants', 'is_inbound_default')) {
                $table->boolean('is_inbound_default')->default(false)->after('inbound_route_priority');
            }
        });
    }

    public function down(): void
    {
        Schema::table('saas_tenants', function (Blueprint $table) {
            foreach ([
                'inbound_keywords_text',
                'inbound_route_priority',
                'is_inbound_default',
            ] as $column) {
                if (Schema::hasColumn('saas_tenants', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
