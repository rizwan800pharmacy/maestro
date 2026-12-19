<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $tenantId = (int) (DB::table('saas_tenants')->where('is_default', 1)->value('id') ?? 1);
        $adminId = (int) (DB::table('users')->where('tenant_id', $tenantId)->where('is_admin', 1)->value('id') ?? 0);
        DB::table('contacts')->where('source_id', 'logisti-demo-supplier-northern')->update(['wa_id' => '971552570362', 'phone_e164' => '+971552570362']);
        $contact = DB::table('contacts')->where('tenant_id', $tenantId)->where('source_id', 'logisti-meta-demo-customer')->first();
        $now = now();
        if (! $contact) {
            $contactId = DB::table('contacts')->insertGetId(['tenant_id' => $tenantId, 'source_id' => 'logisti-meta-demo-customer', 'wa_id' => '971552570361', 'phone_e164' => '+971552570361', 'name' => 'Demo Customer', 'lastname' => 'Demo Customer Account', 'status' => 'active', 'locale' => 'en', 'language' => 'en', 'blocked' => 0, 'created_at' => $now, 'updated_at' => $now]);
        } else { $contactId = (int) $contact->id; }
        $deptId = (int) (DB::table('departments')->where('tenant_id', $tenantId)->where('slug', 'customer-success')->value('id') ?? 0);
        $conversation = DB::table('conversations')->where('tenant_id', $tenantId)->where('contact_id', $contactId)->first();
        if (! $conversation) {
            $conversationId = DB::table('conversations')->insertGetId(['tenant_id' => $tenantId, 'contact_id' => $contactId, 'department_id' => $deptId ?: null, 'assigned_to' => $adminId ?: null, 'status' => 'open', 'priority' => 'normal', 'unread_count' => 1, 'last_message_at' => $now, 'last_customer_message_at' => $now, 'created_at' => $now, 'updated_at' => $now]);
            foreach ([['in', 'Hi LOGISTI, I am checking warehouse space for my business.', 0], ['out', 'Welcome. I can help compare available spaces and share a shortlist with you.', 0]] as [$direction, $body, $minutes]) {
                $created = $now->copy()->subMinutes($minutes);
                DB::table('messages')->insert(['id' => (string) Str::ulid(), 'tenant_id' => $tenantId, 'conversation_id' => $conversationId, 'direction' => $direction, 'type' => 'text', 'body' => $body, 'send_status' => $direction === 'out' ? 'read' : 'delivered', 'sent_at' => $created, 'created_at' => $created, 'updated_at' => $created]);
            }
        }
    }

    public function down(): void
    {
        $tenantId = (int) (DB::table('saas_tenants')->where('is_default', 1)->value('id') ?? 1);
        $ids = DB::table('contacts')->where('tenant_id', $tenantId)->where('source_id', 'logisti-meta-demo-customer')->pluck('id');
        $conversations = DB::table('conversations')->whereIn('contact_id', $ids)->pluck('id');
        DB::table('messages')->whereIn('conversation_id', $conversations)->delete();
        DB::table('conversations')->whereIn('id', $conversations)->delete();
        DB::table('contacts')->whereIn('id', $ids)->delete();
    }
};
