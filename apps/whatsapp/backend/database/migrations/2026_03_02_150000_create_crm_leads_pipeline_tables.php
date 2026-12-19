<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_lead_sources', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('name');
            $table->string('type', 64)->default('manual');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'is_active']);
            $table->unique(['tenant_id', 'name']);
        });

        Schema::create('crm_lead_stages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('name');
            $table->unsignedInteger('position');
            $table->boolean('is_won')->default(false);
            $table->boolean('is_lost')->default(false);
            $table->timestamps();

            $table->unique(['tenant_id', 'name']);
            $table->unique(['tenant_id', 'position']);
            $table->index(['tenant_id', 'is_won', 'is_lost']);
        });

        Schema::create('crm_leads', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('contact_id');
            $table->string('title');
            $table->decimal('value_decimal', 14, 2)->nullable();
            $table->string('currency', 3)->default('AED');
            $table->unsignedBigInteger('stage_id');
            $table->unsignedBigInteger('owner_user_id')->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->date('expected_close_date')->nullable();
            $table->string('status', 32)->default('open');
            $table->timestamps();

            $table->index(['tenant_id', 'stage_id']);
            $table->index(['tenant_id', 'owner_user_id']);
            $table->index(['tenant_id', 'contact_id']);
            $table->index(['tenant_id', 'status']);
            $table->foreign('contact_id')->references('id')->on('contacts')->cascadeOnDelete();
            $table->foreign('stage_id')->references('id')->on('crm_lead_stages')->restrictOnDelete();
            $table->foreign('owner_user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('source_id')->references('id')->on('crm_lead_sources')->nullOnDelete();
        });

        Schema::create('crm_lead_stage_history', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('lead_id');
            $table->unsignedBigInteger('from_stage_id')->nullable();
            $table->unsignedBigInteger('to_stage_id');
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->timestamp('changed_at');
            $table->string('reason')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'lead_id', 'changed_at']);
            $table->foreign('lead_id')->references('id')->on('crm_leads')->cascadeOnDelete();
            $table->foreign('from_stage_id')->references('id')->on('crm_lead_stages')->nullOnDelete();
            $table->foreign('to_stage_id')->references('id')->on('crm_lead_stages')->restrictOnDelete();
            $table->foreign('changed_by')->references('id')->on('users')->nullOnDelete();
        });

        $now = now();
        $tenantIds = DB::table('saas_tenants')->pluck('id');
        $defaults = [
            ['name' => 'New', 'position' => 1, 'is_won' => 0, 'is_lost' => 0],
            ['name' => 'Contacted', 'position' => 2, 'is_won' => 0, 'is_lost' => 0],
            ['name' => 'Qualified', 'position' => 3, 'is_won' => 0, 'is_lost' => 0],
            ['name' => 'Proposal', 'position' => 4, 'is_won' => 0, 'is_lost' => 0],
            ['name' => 'Won', 'position' => 5, 'is_won' => 1, 'is_lost' => 0],
            ['name' => 'Lost', 'position' => 6, 'is_won' => 0, 'is_lost' => 1],
        ];

        foreach ($tenantIds as $tenantId) {
            foreach ($defaults as $stage) {
                DB::table('crm_lead_stages')->updateOrInsert(
                    ['tenant_id' => $tenantId, 'name' => $stage['name']],
                    [
                        'position' => $stage['position'],
                        'is_won' => $stage['is_won'],
                        'is_lost' => $stage['is_lost'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_lead_stage_history');
        Schema::dropIfExists('crm_leads');
        Schema::dropIfExists('crm_lead_stages');
        Schema::dropIfExists('crm_lead_sources');
    }
};
