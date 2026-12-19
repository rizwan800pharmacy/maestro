<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TenantQuickRepliesSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $tenants = DB::table('saas_tenants')
            ->select('id', 'slug')
            ->whereIn('slug', ['fast-logistics', 'myearth', 'digitrack'])
            ->get();

        foreach ($tenants as $tenant) {
            $tenantId = (int) $tenant->id;
            $slug = (string) $tenant->slug;

            $adminId = (int) (DB::table('users')
                ->where('tenant_id', $tenantId)
                ->where('is_admin', 1)
                ->value('id') ?? 0);

            $departmentMap = DB::table('departments')
                ->where('tenant_id', $tenantId)
                ->pluck('id', 'slug')
                ->toArray();

            $items = $this->quickRepliesByTenant($slug);
            foreach ($items as $item) {
                $departmentId = $departmentMap[$item['department_slug']] ?? null;

                DB::table('quick_replies')->updateOrInsert(
                    ['tenant_id' => $tenantId, 'title' => $item['title']],
                    [
                        'tenant_id' => $tenantId,
                        'title' => $item['title'],
                        'content' => $item['content'],
                        'department_id' => $departmentId,
                        'created_by' => $adminId > 0 ? $adminId : null,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
            }
        }
    }

    private function quickRepliesByTenant(string $slug): array
    {
        return match ($slug) {
            'fast-logistics' => [
                ['title' => 'Pickup Scheduled', 'content' => 'Your pickup is scheduled for {{DATE}} {{TIME}}.', 'department_slug' => 'dispatch'],
                ['title' => 'Driver Assigned', 'content' => 'A driver has been assigned. Tracking updates will follow shortly.', 'department_slug' => 'dispatch'],
                ['title' => 'Shipment Delayed', 'content' => 'We are facing a delay due to {{REASON}}. New ETA: {{ETA}}.', 'department_slug' => 'tracking'],
                ['title' => 'Shipment Delivered', 'content' => 'Your shipment has been delivered successfully. Thank you for choosing us.', 'department_slug' => 'tracking'],
                ['title' => 'Support Escalated', 'content' => 'Your request has been escalated to our senior support team.', 'department_slug' => 'customer-support'],
                ['title' => 'Case Closed', 'content' => 'Your support case is now closed. Reply if you need anything else.', 'department_slug' => 'customer-support'],
            ],
            'myearth' => [
                ['title' => 'Quotation Shared', 'content' => 'Your quotation is shared. Please confirm quantity and delivery terms.', 'department_slug' => 'sales'],
                ['title' => 'Sample Available', 'content' => 'Product samples are ready. Share your delivery details to dispatch.', 'department_slug' => 'sales'],
                ['title' => 'Production Started', 'content' => 'Production has started for your order. We will update completion date soon.', 'department_slug' => 'production'],
                ['title' => 'Quality Check Done', 'content' => 'Final quality checks are completed. Dispatch preparation is in progress.', 'department_slug' => 'production'],
                ['title' => 'Export Documents Ready', 'content' => 'All export documents are prepared and shared for review.', 'department_slug' => 'import-export'],
                ['title' => 'Container Dispatched', 'content' => 'Your container has been dispatched. Shipping line details will be sent.', 'department_slug' => 'import-export'],
            ],
            'digitrack' => [
                ['title' => 'Tracker Online', 'content' => 'Device is online now and telemetry is flowing correctly.', 'department_slug' => 'iot-support'],
                ['title' => 'Device Offline Alert', 'content' => 'We detected the device is offline. Team is diagnosing connectivity.', 'department_slug' => 'iot-support'],
                ['title' => 'Fleet Onboarding Scheduled', 'content' => 'Onboarding session is scheduled for {{DATE}} at {{TIME}}.', 'department_slug' => 'implementation'],
                ['title' => 'Training Completed', 'content' => 'User training is completed. Please share feedback from your team.', 'department_slug' => 'implementation'],
                ['title' => 'Route Alert Raised', 'content' => 'Route alert has been raised and operations team is reviewing.', 'department_slug' => 'fleet-operations'],
                ['title' => 'Fleet Status Shared', 'content' => 'Live fleet status report has been shared to your registered email.', 'department_slug' => 'fleet-operations'],
            ],
            default => [],
        };
    }
}

