<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $tenantId = (int) (DB::table('saas_tenants')->where('is_default', 1)->value('id') ?? 1);
        $adminId = (int) (DB::table('users')->where('tenant_id', $tenantId)->where('is_admin', 1)->value('id') ?? 0);
        $now = now();

        $contact = DB::table('contacts')->where('tenant_id', $tenantId)->where('source_id', 'logisti-central-customer')->first();
        if (! $contact) {
            $contactId = DB::table('contacts')->insertGetId([
                'tenant_id' => $tenantId,
                'source_id' => 'logisti-central-customer',
                'wa_id' => '971552570361',
                'phone_e164' => '+971552570361',
                'name' => 'Demo Customer',
                'lastname' => 'Demo Customer Account',
                'status' => 'active',
                'locale' => 'en',
                'language' => 'en',
                'blocked' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $contactId = (int) $contact->id;
            DB::table('contacts')->where('id', $contactId)->update([
                'wa_id' => '971552570361',
                'phone_e164' => '+971552570361',
                'name' => 'Demo Customer',
                'lastname' => 'Demo Customer Account',
                'updated_at' => $now,
            ]);
        }

        // Keep the real LOGISTI-linked contact discoverable in the inbox without
        // inventing a WhatsApp message or booking.
        $exists = DB::table('conversations')->where('tenant_id', $tenantId)->where('contact_id', $contactId)->exists();
        if (! $exists) {
            $departmentId = DB::table('departments')->where('tenant_id', $tenantId)->where('slug', 'customer-success')->value('id');
            DB::table('conversations')->insert([
                'tenant_id' => $tenantId,
                'contact_id' => $contactId,
                'department_id' => $departmentId,
                'assigned_to' => $adminId ?: null,
                'status' => 'open',
                'priority' => 'normal',
                'unread_count' => 0,
                'last_message_at' => null,
                'last_customer_message_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        $tenantId = (int) (DB::table('saas_tenants')->where('is_default', 1)->value('id') ?? 1);
        $ids = DB::table('contacts')->where('tenant_id', $tenantId)->where('source_id', 'logisti-central-customer')->pluck('id');
        if ($ids->isEmpty()) return;
        DB::table('conversations')->whereIn('contact_id', $ids)->delete();
        DB::table('contacts')->whereIn('id', $ids)->delete();
    }
};
