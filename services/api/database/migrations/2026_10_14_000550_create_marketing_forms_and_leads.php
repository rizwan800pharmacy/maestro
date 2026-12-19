<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_forms', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('status', 30)->default('draft');
            $t->unsignedInteger('current_version')->default(1);
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
        });
        Schema::create('marketing_form_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('marketing_form_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('version');
            $t->jsonb('fields');
            $t->text('consent_text');
            $t->string('success_message');
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
            $t->unique(['marketing_form_id', 'version']);
        });
        Schema::create('crm_leads', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('marketing_form_id')->constrained()->restrictOnDelete();
            $t->foreignId('marketing_form_version_id')->constrained()->restrictOnDelete();
            $t->string('status', 30)->default('new');
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('phone', 32)->nullable();
            $t->string('company')->nullable();
            $t->text('message')->nullable();
            $t->jsonb('data')->nullable();
            $t->jsonb('attribution')->nullable();
            $t->text('consent_text');
            $t->timestampTz('consented_at');
            $t->string('ip_hash', 64);
            $t->string('user_agent_hash', 64)->nullable();
            $t->timestamps();
            $t->index(['status', 'created_at']);
        });
        $now = now();
        DB::table('permissions')->insert([['key' => 'marketing.forms.manage', 'name' => 'Manage marketing forms', 'created_at' => $now, 'updated_at' => $now], ['key' => 'crm.leads.manage', 'name' => 'Manage CRM leads', 'created_at' => $now, 'updated_at' => $now]]);
        DB::table('role_permissions')->insert([['role_key' => 'platform_admin', 'permission_key' => 'marketing.forms.manage'], ['role_key' => 'platform_admin', 'permission_key' => 'crm.leads.manage']]);
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_leads');
        Schema::dropIfExists('marketing_form_versions');
        Schema::dropIfExists('marketing_forms');
        DB::table('role_permissions')->whereIn('permission_key', ['marketing.forms.manage', 'crm.leads.manage'])->delete();
        DB::table('permissions')->whereIn('key', ['marketing.forms.manage', 'crm.leads.manage'])->delete();
    }
};
