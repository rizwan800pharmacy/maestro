<?php

namespace App\Services\Auth;

class PermissionService
{
    /**
     * @return array<string, array{module: string, description: string}>
     */
    public static function catalog(): array
    {
        return [
            'panel.inbox.view' => ['module' => 'panel', 'description' => 'View inbox and conversation lists'],
            'panel.reply' => ['module' => 'panel', 'description' => 'Send replies to conversations'],
            'panel.assign' => ['module' => 'panel', 'description' => 'Assign or transfer conversations'],
            'panel.tags.manage' => ['module' => 'panel', 'description' => 'Manage inbox/conversation tags'],

            'crm.contacts.view' => ['module' => 'crm', 'description' => 'View contacts'],
            'crm.contacts.create' => ['module' => 'crm', 'description' => 'Create contacts'],
            'crm.contacts.update' => ['module' => 'crm', 'description' => 'Update contacts'],
            'crm.contacts.delete' => ['module' => 'crm', 'description' => 'Delete contacts'],

            'crm.notes.view' => ['module' => 'crm', 'description' => 'View contact notes'],
            'crm.notes.create' => ['module' => 'crm', 'description' => 'Create/update/delete contact notes'],
            'crm.optins.manage' => ['module' => 'crm', 'description' => 'Manage contact opt-ins'],

            'crm.leads.view' => ['module' => 'crm', 'description' => 'View leads'],
            'crm.leads.create' => ['module' => 'crm', 'description' => 'Create leads'],
            'crm.leads.update' => ['module' => 'crm', 'description' => 'Update leads'],
            'crm.leads.move_stage' => ['module' => 'crm', 'description' => 'Move leads between stages'],
            'crm.leads.close' => ['module' => 'crm', 'description' => 'Close leads as won/lost'],

            'crm.activities.view' => ['module' => 'crm', 'description' => 'View activities'],
            'crm.activities.create' => ['module' => 'crm', 'description' => 'Create activities'],
            'crm.activities.update' => ['module' => 'crm', 'description' => 'Update activities'],
            'crm.activities.complete' => ['module' => 'crm', 'description' => 'Complete activities'],
            'crm.timeline.view' => ['module' => 'crm', 'description' => 'View timeline events'],
            'crm.orders.view' => ['module' => 'crm', 'description' => 'View CRM orders'],
            'crm.orders.import' => ['module' => 'crm', 'description' => 'Import CRM orders'],
            'crm.reports.view' => ['module' => 'crm', 'description' => 'View CRM reports/analytics'],

            'admin.tenants.manage' => ['module' => 'admin', 'description' => 'Manage SaaS tenants'],
            'admin.plans.manage' => ['module' => 'admin', 'description' => 'Manage SaaS plans'],
            'admin.feature_overrides.manage' => ['module' => 'admin', 'description' => 'Manage tenant feature overrides'],
            'admin.catalog.manage' => ['module' => 'admin', 'description' => 'Manage tenant courses and packages'],
            'admin.sales.manage' => ['module' => 'admin', 'description' => 'Manage sales quotes and deal records'],
            'admin.payments.manage' => ['module' => 'admin', 'description' => 'Manage payment records and collection status'],
            'admin.bookings.manage' => ['module' => 'admin', 'description' => 'Manage class bookings and enrollments'],
        ];
    }

    public function hasPermission(?object $user, string $permission): bool
    {
        if (!$user) {
            return false;
        }

        $permissions = $this->permissionsForUser($user);

        if (in_array('*', $permissions, true)) {
            return true;
        }

        return in_array($permission, $permissions, true);
    }

    public function permissionsForUser(?object $user): array
    {
        if (!$user) {
            return [];
        }

        if (!empty($user->is_super_admin)) {
            return ['*'];
        }

        $permissions = [
            'panel.inbox.view',
            'panel.reply',
            'crm.contacts.view',
            'crm.contacts.create',
            'crm.contacts.update',
            'crm.notes.view',
            'crm.notes.create',
            'crm.leads.view',
            'crm.leads.create',
            'crm.leads.update',
            'crm.leads.move_stage',
            'crm.activities.view',
            'crm.activities.create',
            'crm.activities.complete',
            'crm.timeline.view',
            'crm.orders.view',
        ];

        if (!empty($user->is_admin)) {
            $permissions[] = 'panel.assign';
            $permissions[] = 'panel.tags.manage';
            $permissions[] = 'crm.contacts.delete';
            $permissions[] = 'crm.optins.manage';
            $permissions[] = 'crm.leads.close';
            $permissions[] = 'crm.activities.update';
            $permissions[] = 'crm.orders.import';
            $permissions[] = 'crm.reports.view';
            $permissions[] = 'admin.tenants.manage';
            $permissions[] = 'admin.catalog.manage';
            $permissions[] = 'admin.sales.manage';
            $permissions[] = 'admin.payments.manage';
            $permissions[] = 'admin.bookings.manage';
        }

        $extraPermissions = is_array($user->permissions_json ?? null) ? $user->permissions_json : [];
        foreach ($extraPermissions as $permission) {
            if (is_string($permission) && $permission !== '') {
                $permissions[] = $permission;
            }
        }

        return array_values(array_unique($permissions));
    }
}
