<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('saas_tenants')) {
            Schema::table('saas_tenants', function (Blueprint $table) {
                if (!Schema::hasColumn('saas_tenants', 'wa_access_token')) {
                    $table->text('wa_access_token')->nullable()->after('db_options');
                }
                if (!Schema::hasColumn('saas_tenants', 'wa_phone_number_id')) {
                    $table->string('wa_phone_number_id', 64)->nullable()->after('wa_access_token');
                }
                if (!Schema::hasColumn('saas_tenants', 'wa_app_secret')) {
                    $table->string('wa_app_secret', 191)->nullable()->after('wa_phone_number_id');
                }
                if (!Schema::hasColumn('saas_tenants', 'wa_verify_token')) {
                    $table->string('wa_verify_token', 191)->nullable()->after('wa_app_secret');
                }
                if (!Schema::hasColumn('saas_tenants', 'wa_business_account_id')) {
                    $table->string('wa_business_account_id', 64)->nullable()->after('wa_verify_token');
                }
            });

            if (!$this->indexExists('saas_tenants', 'saas_tenants_wa_phone_number_id_index')) {
                Schema::table('saas_tenants', function (Blueprint $table) {
                    $table->index('wa_phone_number_id', 'saas_tenants_wa_phone_number_id_index');
                });
            }
            if (!$this->indexExists('saas_tenants', 'saas_tenants_wa_verify_token_index')) {
                Schema::table('saas_tenants', function (Blueprint $table) {
                    $table->index('wa_verify_token', 'saas_tenants_wa_verify_token_index');
                });
            }
        }

        $defaultTenantId = (int) (DB::table('saas_tenants')->where('is_default', 1)->value('id')
            ?? DB::table('saas_tenants')->where('slug', 'default')->value('id')
            ?? 1);

        if (Schema::hasTable('routing_rules')) {
            Schema::table('routing_rules', function (Blueprint $table) {
                if (!Schema::hasColumn('routing_rules', 'tenant_id')) {
                    $table->unsignedBigInteger('tenant_id')->nullable()->after('id');
                }
            });
            DB::table('routing_rules')->whereNull('tenant_id')->update(['tenant_id' => $defaultTenantId]);
            if (!$this->indexExists('routing_rules', 'routing_rules_tenant_id_index')) {
                Schema::table('routing_rules', function (Blueprint $table) {
                    $table->index('tenant_id', 'routing_rules_tenant_id_index');
                });
            }
            $this->dropIndexIfExists('routing_rules', 'routing_rules_route_key_unique');
            if (!$this->indexExists('routing_rules', 'routing_rules_tenant_route_key_unique')) {
                DB::statement('ALTER TABLE routing_rules ADD UNIQUE routing_rules_tenant_route_key_unique (tenant_id, route_key)');
            }
        }

        if (Schema::hasTable('wa_templates')) {
            Schema::table('wa_templates', function (Blueprint $table) {
                if (!Schema::hasColumn('wa_templates', 'tenant_id')) {
                    $table->unsignedBigInteger('tenant_id')->nullable()->after('id');
                }
            });
            DB::table('wa_templates')->whereNull('tenant_id')->update(['tenant_id' => $defaultTenantId]);
            if (!$this->indexExists('wa_templates', 'wa_templates_tenant_id_index')) {
                Schema::table('wa_templates', function (Blueprint $table) {
                    $table->index('tenant_id', 'wa_templates_tenant_id_index');
                });
            }
            $this->dropIndexIfExists('wa_templates', 'wa_templates_name_language_unique');
            if (!$this->indexExists('wa_templates', 'wa_templates_tenant_name_language_unique')) {
                DB::statement('ALTER TABLE wa_templates ADD UNIQUE wa_templates_tenant_name_language_unique (tenant_id, name, language)');
            }
        }

        if (Schema::hasTable('quick_replies')) {
            Schema::table('quick_replies', function (Blueprint $table) {
                if (!Schema::hasColumn('quick_replies', 'tenant_id')) {
                    $table->unsignedBigInteger('tenant_id')->nullable()->after('id');
                }
            });
            DB::table('quick_replies')->whereNull('tenant_id')->update(['tenant_id' => $defaultTenantId]);
            if (!$this->indexExists('quick_replies', 'quick_replies_tenant_id_index')) {
                Schema::table('quick_replies', function (Blueprint $table) {
                    $table->index('tenant_id', 'quick_replies_tenant_id_index');
                });
            }
        }

        if (Schema::hasTable('departments')) {
            $this->dropIndexIfExists('departments', 'departments_name_unique');
            $this->dropIndexIfExists('departments', 'departments_slug_unique');
            if (!$this->indexExists('departments', 'departments_tenant_name_unique')) {
                DB::statement('ALTER TABLE departments ADD UNIQUE departments_tenant_name_unique (tenant_id, name)');
            }
            if (!$this->indexExists('departments', 'departments_tenant_slug_unique')) {
                DB::statement('ALTER TABLE departments ADD UNIQUE departments_tenant_slug_unique (tenant_id, slug)');
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('departments')) {
            $this->dropIndexIfExists('departments', 'departments_tenant_name_unique');
            $this->dropIndexIfExists('departments', 'departments_tenant_slug_unique');
            if (!$this->indexExists('departments', 'departments_name_unique')) {
                DB::statement('ALTER TABLE departments ADD UNIQUE departments_name_unique (name)');
            }
            if (!$this->indexExists('departments', 'departments_slug_unique')) {
                DB::statement('ALTER TABLE departments ADD UNIQUE departments_slug_unique (slug)');
            }
        }

        if (Schema::hasTable('quick_replies')) {
            $this->dropIndexIfExists('quick_replies', 'quick_replies_tenant_id_index');
            if (Schema::hasColumn('quick_replies', 'tenant_id')) {
                Schema::table('quick_replies', function (Blueprint $table) {
                    $table->dropColumn('tenant_id');
                });
            }
        }

        if (Schema::hasTable('wa_templates')) {
            $this->dropIndexIfExists('wa_templates', 'wa_templates_tenant_name_language_unique');
            if (!$this->indexExists('wa_templates', 'wa_templates_name_language_unique')) {
                DB::statement('ALTER TABLE wa_templates ADD UNIQUE wa_templates_name_language_unique (name, language)');
            }
            $this->dropIndexIfExists('wa_templates', 'wa_templates_tenant_id_index');
            if (Schema::hasColumn('wa_templates', 'tenant_id')) {
                Schema::table('wa_templates', function (Blueprint $table) {
                    $table->dropColumn('tenant_id');
                });
            }
        }

        if (Schema::hasTable('routing_rules')) {
            $this->dropIndexIfExists('routing_rules', 'routing_rules_tenant_route_key_unique');
            if (!$this->indexExists('routing_rules', 'routing_rules_route_key_unique')) {
                DB::statement('ALTER TABLE routing_rules ADD UNIQUE routing_rules_route_key_unique (route_key)');
            }
            $this->dropIndexIfExists('routing_rules', 'routing_rules_tenant_id_index');
            if (Schema::hasColumn('routing_rules', 'tenant_id')) {
                Schema::table('routing_rules', function (Blueprint $table) {
                    $table->dropColumn('tenant_id');
                });
            }
        }

        if (Schema::hasTable('saas_tenants')) {
            $this->dropIndexIfExists('saas_tenants', 'saas_tenants_wa_phone_number_id_index');
            $this->dropIndexIfExists('saas_tenants', 'saas_tenants_wa_verify_token_index');
            Schema::table('saas_tenants', function (Blueprint $table) {
                foreach ([
                    'wa_access_token',
                    'wa_phone_number_id',
                    'wa_app_secret',
                    'wa_verify_token',
                    'wa_business_account_id',
                ] as $col) {
                    if (Schema::hasColumn('saas_tenants', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }

    private function indexExists(string $table, string $index): bool
    {
        $dbName = DB::getDatabaseName();
        $exists = DB::selectOne(
            'SELECT 1 FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ? LIMIT 1',
            [$dbName, $table, $index]
        );

        return (bool) $exists;
    }

    private function dropIndexIfExists(string $table, string $index): void
    {
        if ($this->indexExists($table, $index)) {
            DB::statement("ALTER TABLE {$table} DROP INDEX {$index}");
        }
    }
};
