<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $tenantId = (int) (DB::table('saas_tenants')->where('is_default', 1)->value('id')
            ?? DB::table('saas_tenants')->where('slug', 'default')->value('id') ?? 1);
        $adminId = (int) (DB::table('users')->where('tenant_id', $tenantId)->where('is_admin', 1)->value('id')
            ?? DB::table('users')->where('tenant_id', $tenantId)->orderBy('id')->value('id') ?? 0);

        $customer = $this->contact($tenantId, [
            'source_id' => 'logisti-demo-customer-maya', 'wa_id' => '971501111111', 'phone_e164' => '+971501111111',
            'name' => 'Maya Rahman', 'lastname' => 'Crescent Retail LLC', 'status' => 'active',
        ], $now);
        $supplier = $this->contact($tenantId, [
            'source_id' => 'logisti-demo-supplier-northern', 'wa_id' => '971552570361', 'phone_e164' => '+971552570361',
            'name' => 'Omar Al Mansoori', 'lastname' => 'Northern Emirates Storage FZE', 'status' => 'active',
        ], $now);

        $customerDept = (int) DB::table('departments')->where('tenant_id', $tenantId)->where('slug', 'customer-success')->value('id');
        $supplierDept = (int) DB::table('departments')->where('tenant_id', $tenantId)->where('slug', 'supplier-operations')->value('id');

        $this->conversation($tenantId, $customer, $customerDept, $adminId, [
            ['in', 'Hi LOGISTI, I need 500 sqm of ambient storage in Dubai from 1 December.', 4],
            ['out', 'Thanks Maya. I found several matching spaces. I can also help you compare rates and request a booking.', 3],
            ['in', 'Please send me the best two options and include inbound and outbound charges.', 1],
        ], $now);

        $this->conversation($tenantId, $supplier, $supplierDept, $adminId, [
            ['in', 'Hello, we have availability for 8,400 sqm at our SAIF Zone facility.', 7],
            ['out', 'Great. Please confirm the December availability and upload the latest warehouse certificates.', 6],
            ['in', 'Availability is confirmed. I will upload the documents today.', 2],
        ], $now);
    }

    private function contact(int $tenantId, array $data, $now): int
    {
        $values = array_merge($data, [
            'tenant_id' => $tenantId, 'locale' => 'en', 'language' => 'en', 'blocked' => 0,
            'created_at' => $now->copy()->subDays(4), 'updated_at' => $now,
        ]);
        DB::table('contacts')->updateOrInsert(['tenant_id' => $tenantId, 'source_id' => $data['source_id']], $values);
        return (int) DB::table('contacts')->where('tenant_id', $tenantId)->where('source_id', $data['source_id'])->value('id');
    }

    private function conversation(int $tenantId, int $contactId, int $departmentId, int $adminId, array $messages, $now): void
    {
        $existing = DB::table('conversations')->where('tenant_id', $tenantId)->where('contact_id', $contactId)->first();
        $lastAt = $now->copy()->subMinutes(2);
        if ($existing) {
            $conversationId = (int) $existing->id;
            DB::table('conversations')->where('id', $conversationId)->update([
                'department_id' => $departmentId, 'assigned_to' => $adminId ?: null, 'status' => 'open',
                'priority' => 'normal', 'unread_count' => 1, 'last_message_at' => $lastAt,
                'last_customer_message_at' => $lastAt, 'updated_at' => $now,
            ]);
            return;
        }

        $conversationId = (int) DB::table('conversations')->insertGetId([
            'tenant_id' => $tenantId, 'contact_id' => $contactId, 'department_id' => $departmentId,
            'assigned_to' => $adminId ?: null, 'status' => 'open', 'priority' => 'normal', 'unread_count' => 1,
            'last_message_at' => $lastAt, 'last_customer_message_at' => $lastAt,
            'created_at' => $now->copy()->subMinutes(20), 'updated_at' => $now,
        ]);

        foreach (array_reverse($messages) as $index => [$direction, $body, $minutesAgo]) {
            $created = $now->copy()->subMinutes($minutesAgo);
            DB::table('messages')->insert([
                'id' => (string) Str::ulid(), 'tenant_id' => $tenantId, 'conversation_id' => $conversationId,
                'direction' => $direction, 'type' => 'text', 'body' => $body, 'send_status' => $direction === 'out' ? 'read' : 'delivered',
                'sent_at' => $created, 'created_at' => $created, 'updated_at' => $created,
            ]);
        }
    }

    public function down(): void
    {
        $tenantId = (int) (DB::table('saas_tenants')->where('is_default', 1)->value('id') ?? 1);
        $contactIds = DB::table('contacts')->where('tenant_id', $tenantId)->whereIn('source_id', ['logisti-demo-customer-maya', 'logisti-demo-supplier-northern'])->pluck('id');
        $conversationIds = DB::table('conversations')->where('tenant_id', $tenantId)->whereIn('contact_id', $contactIds)->pluck('id');
        DB::table('messages')->whereIn('conversation_id', $conversationIds)->delete();
        DB::table('conversations')->whereIn('id', $conversationIds)->delete();
        DB::table('contacts')->whereIn('id', $contactIds)->delete();
    }
};
