<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');



use Illuminate\Support\Facades\Cache;

Artisan::command('wa:token {token}', function (string $token) {
    Cache::forever('wa:token', $token);
    $this->info('WhatsApp token updated in cache.');
});

Schedule::command('crm:dispatch-activity-reminders')->everyFiveMinutes();

Artisan::command('logisti:connect-support-ai', function () {
    $url = rtrim((string) config('services.logisti.identity_url'), '/');
    $token = (string) config('services.logisti.integration_token');
    if ($url === '' || $token === '') { $this->error('LOGISTI integration URL and token are required.'); return 1; }
    try {
        $agents = collect(\Illuminate\Support\Facades\Http::timeout(15)->acceptJson()->withHeaders(['X-Support-Integration-Token' => $token])->get($url.'/api/v1/integrations/support/ai-agents')->throw()->json('data', []));
    } catch (\Throwable $error) { $this->error('Unable to retrieve LOGISTI AI agents: '.$error->getMessage()); return 1; }
    $tenantId = \App\Models\SaasTenant::where('is_default', true)->value('id');
    if (! $tenantId) { $this->error('Default support tenant not found.'); return 1; }
    $mapping = [
        'customer-success' => 'LOGISTI Customer Support Assistant',
        'supplier-operations' => 'LOGISTI Supplier Relations Assistant',
        'bookings-payments' => 'LOGISTI Booking Assistant',
        'logisti-admin' => 'LOGISTI Customer Support Assistant',
    ];
    $changes = [];
    foreach ($mapping as $slug => $name) {
        $department = \App\Models\Department::withoutGlobalScope('tenant')->where('tenant_id', $tenantId)->where('slug', $slug)->first();
        $agent = $agents->firstWhere('name', $name);
        if (! $department || ! $agent) { $this->error('Missing department or active AI agent for '.$slug); return 1; }
        if (! $department->logisti_ai_agent_id) $changes[] = [$department, (int) $agent['id']];
    }
    \Illuminate\Support\Facades\DB::transaction(function () use ($changes): void {
        foreach ($changes as [$department, $id]) $department->update(['logisti_ai_agent_id' => $id]);
    });
    $this->info('Connected '.count($changes).' unlinked support departments; existing links were preserved.');
    return 0;
})->purpose('Connect unlinked LOGISTI support departments to the matching AI agents');

Artisan::command('logisti:setup-sales', function () {
    $url = rtrim((string) config('services.logisti.identity_url'), '/');
    $token = (string) config('services.logisti.integration_token');
    if ($url === '' || $token === '') { $this->error('LOGISTI integration URL and token are required.'); return 1; }
    try {
        $agents = collect(\Illuminate\Support\Facades\Http::timeout(15)->acceptJson()->withHeaders(['X-Support-Integration-Token' => $token])->get($url.'/api/v1/integrations/support/ai-agents')->throw()->json('data', []));
    } catch (\Throwable $error) { $this->error('Unable to retrieve LOGISTI AI agents: '.$error->getMessage()); return 1; }
    $agent = $agents->firstWhere('name', 'LOGISTI Sales Assistant');
    $tenantId = \App\Models\SaasTenant::where('is_default', true)->value('id');
    if (! $agent || ! $tenantId) { $this->error('Default tenant and active Sales AI agent are required.'); return 1; }
    $existing = \App\Models\Department::withoutGlobalScope('tenant')->where('tenant_id', $tenantId)->where('slug', 'sales')->first();
    if ($existing) { $this->info('Sales department already exists; its configuration was preserved.'); return 0; }
    $hours = array_fill_keys(['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'], [['start' => '00:00', 'end' => '23:59']]);
    $department = new \App\Models\Department(['tenant_id' => $tenantId, 'name' => 'Sales', 'slug' => 'sales', 'description' => 'Find warehouse space and receive selected options.', 'is_active' => true, 'is_default' => false, 'is_dummy' => false, 'timezone' => 'Asia/Dubai', 'working_hours' => $hours, 'logisti_ai_agent_id' => (int) $agent['id'], 'logisti_workflow_slug' => 'sales-warehouse-intake']);
    $department->save();
    $this->info('Sales department created with the Sales AI and warehouse intake workflow.');
    return 0;
})->purpose('Create the LOGISTI Sales department without changing existing departments');

Artisan::command('logisti:link-department-workflows', function () {
    $url = rtrim((string) config('services.logisti.identity_url'), '/');
    $token = (string) config('services.logisti.integration_token');
    if ($url === '' || $token === '') { $this->error('LOGISTI integration URL and token are required.'); return 1; }
    try {
        $headers = ['X-Support-Integration-Token' => $token];
        $agents = collect(\Illuminate\Support\Facades\Http::timeout(15)->acceptJson()->withHeaders($headers)->get($url.'/api/v1/integrations/support/ai-agents')->throw()->json('data', []));
        $workflows = collect(\Illuminate\Support\Facades\Http::timeout(15)->acceptJson()->withHeaders($headers)->get($url.'/api/v1/integrations/support/workflows')->throw()->json('data', []));
    } catch (\Throwable $error) { $this->error('Unable to retrieve LOGISTI configuration: '.$error->getMessage()); return 1; }
    $tenantId = \App\Models\SaasTenant::where('is_default', true)->value('id');
    if (! $tenantId) { $this->error('Default support tenant not found.'); return 1; }
    $mapping = [
        'customer-success' => ['LOGISTI Customer Support Assistant', 'whatsapp-logistics-intake'],
        'supplier-operations' => ['LOGISTI Supplier Relations Assistant', 'whatsapp-logistics-intake'],
        'bookings-payments' => ['LOGISTI Booking Assistant', 'booking-approval-and-payment'],
        'logisti-admin' => ['LOGISTI Customer Support Assistant', 'whatsapp-logistics-intake'],
        'sales' => ['LOGISTI Sales Assistant', 'sales-warehouse-intake'],
    ];
    $changes = [];
    foreach ($mapping as $slug => [$agentName, $workflowSlug]) {
        $department = \App\Models\Department::withoutGlobalScope('tenant')->where('tenant_id', $tenantId)->where('slug', $slug)->first();
        $agent = $agents->firstWhere('name', $agentName);
        $workflow = $workflows->firstWhere('slug', $workflowSlug);
        if (! $department || ! $agent || ! $workflow) { $this->error('Missing department, active AI, or active workflow for '.$slug); return 1; }
        $changes[] = [$department, (int) $agent['id'], $workflowSlug];
    }
    \Illuminate\Support\Facades\DB::transaction(function () use ($changes): void {
        foreach ($changes as [$department, $agentId, $workflowSlug]) $department->update(['logisti_ai_agent_id' => $agentId, 'logisti_workflow_slug' => $workflowSlug]);
    });
    foreach ($mapping as $slug => [$agentName, $workflowSlug]) $this->line("{$slug}: {$agentName} / {$workflowSlug}");
    $this->warn('Only message-triggered intake workflows execute in WhatsApp. Booking and other event-triggered definitions require their own executor.');
    return 0;
})->purpose('Link LOGISTI support departments to their matching AI agents and workflow definitions');
