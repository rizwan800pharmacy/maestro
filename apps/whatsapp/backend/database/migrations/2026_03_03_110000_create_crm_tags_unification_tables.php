<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_tags', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('name');
            $table->string('slug', 191);
            $table->string('color', 32)->nullable();
            $table->boolean('enabled')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'name'], 'crm_tags_tenant_name_unique');
            $table->unique(['tenant_id', 'slug'], 'crm_tags_tenant_slug_unique');
            $table->index(['tenant_id', 'enabled', 'sort_order'], 'crm_tags_tenant_enabled_sort_idx');
        });

        Schema::create('crm_conversation_tags', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('conversation_id');
            $table->unsignedBigInteger('crm_tag_id');
            $table->timestamps();

            $table->unique(['tenant_id', 'conversation_id', 'crm_tag_id'], 'crm_conv_tags_unique');
            $table->index(['tenant_id', 'crm_tag_id'], 'crm_conv_tags_tenant_tag_idx');
            $table->foreign('conversation_id')->references('id')->on('conversations')->cascadeOnDelete();
            $table->foreign('crm_tag_id')->references('id')->on('crm_tags')->cascadeOnDelete();
        });

        Schema::create('crm_contact_tags', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('contact_id');
            $table->unsignedBigInteger('crm_tag_id');
            $table->timestamps();

            $table->unique(['tenant_id', 'contact_id', 'crm_tag_id'], 'crm_contact_tags_unique');
            $table->index(['tenant_id', 'crm_tag_id'], 'crm_contact_tags_tenant_tag_idx');
            $table->foreign('contact_id')->references('id')->on('contacts')->cascadeOnDelete();
            $table->foreign('crm_tag_id')->references('id')->on('crm_tags')->cascadeOnDelete();
        });

        // conversation_tags compatibility update: move unique(name) to unique(tenant_id,name)
        try {
            DB::statement('ALTER TABLE conversation_tags DROP INDEX conversation_tags_name_unique');
        } catch (\Throwable $e) {
        }
        try {
            DB::statement('ALTER TABLE conversation_tags ADD UNIQUE conversation_tags_tenant_name_unique (tenant_id, name)');
        } catch (\Throwable $e) {
        }

        $defaultTenantId = (int) (DB::table('saas_tenants')->where('is_default', 1)->orWhere('slug', 'default')->value('id') ?: 0);
        $now = now();

        // Backfill crm_tags from existing conversation_tags catalog.
        DB::table('conversation_tags')->orderBy('id')->chunkById(500, function ($rows) use ($defaultTenantId, $now) {
            foreach ($rows as $row) {
                $tenantId = (int) ($row->tenant_id ?: $defaultTenantId);
                if ($tenantId <= 0 || empty($row->name)) {
                    continue;
                }

                DB::table('crm_tags')->updateOrInsert(
                    ['tenant_id' => $tenantId, 'name' => $row->name],
                    [
                        'slug' => Str::slug((string) $row->name) ?: Str::lower((string) $row->name),
                        'enabled' => (int) ($row->enabled ?? 1),
                        'sort_order' => (int) ($row->sort_order ?? 0),
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
            }
        });

        // Backfill crm_conversation_tags from conversations.tags JSON.
        DB::table('conversations')
            ->select(['id', 'tenant_id', 'tags'])
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($defaultTenantId, $now) {
                foreach ($rows as $row) {
                    $tenantId = (int) ($row->tenant_id ?: $defaultTenantId);
                    if ($tenantId <= 0 || empty($row->tags)) {
                        continue;
                    }

                    $tags = json_decode((string) $row->tags, true);
                    if (!is_array($tags)) {
                        continue;
                    }

                    foreach ($tags as $tagNameRaw) {
                        $tagName = trim((string) $tagNameRaw);
                        if ($tagName === '') {
                            continue;
                        }

                        DB::table('conversation_tags')->updateOrInsert(
                            ['tenant_id' => $tenantId, 'name' => $tagName],
                            ['enabled' => 1, 'sort_order' => 0, 'updated_at' => $now, 'created_at' => $now]
                        );

                        DB::table('crm_tags')->updateOrInsert(
                            ['tenant_id' => $tenantId, 'name' => $tagName],
                            [
                                'slug' => Str::slug($tagName) ?: Str::lower($tagName),
                                'enabled' => 1,
                                'sort_order' => 0,
                                'updated_at' => $now,
                                'created_at' => $now,
                            ]
                        );

                        $crmTagId = DB::table('crm_tags')
                            ->where('tenant_id', $tenantId)
                            ->where('name', $tagName)
                            ->value('id');

                        if ($crmTagId) {
                            DB::table('crm_conversation_tags')->updateOrInsert(
                                ['tenant_id' => $tenantId, 'conversation_id' => $row->id, 'crm_tag_id' => $crmTagId],
                                ['updated_at' => $now, 'created_at' => $now]
                            );
                        }
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_contact_tags');
        Schema::dropIfExists('crm_conversation_tags');
        Schema::dropIfExists('crm_tags');

        try {
            DB::statement('ALTER TABLE conversation_tags DROP INDEX conversation_tags_tenant_name_unique');
        } catch (\Throwable $e) {
        }
        try {
            DB::statement('ALTER TABLE conversation_tags ADD UNIQUE conversation_tags_name_unique (name)');
        } catch (\Throwable $e) {
        }
    }
};
