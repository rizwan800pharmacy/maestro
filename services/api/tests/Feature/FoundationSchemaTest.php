<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FoundationSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_foundation_modules_have_their_owned_tables(): void
    {
        foreach ([
            'users', 'organizations', 'memberships', 'audit_logs', 'event_outbox',
            'roles', 'permissions', 'role_permissions', 'pages', 'page_versions', 'page_publications', 'media_assets', 'media_usages', 'redirects', 'notification_templates',
            'device_installations', 'notification_deliveries',
            'platform_settings', 'backup_runs',
            'supplier_profiles',
            'warehouses',
            'customer_requirements',
            'quotations',
            'bookings',
            'capacity_holds',
            'payment_intents', 'payment_events',
            'booking_contracts', 'billing_invoices', 'finance_ledger_entries',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected foundation table {$table}.");
        }
    }
}
