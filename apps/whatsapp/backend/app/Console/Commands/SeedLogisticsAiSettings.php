<?php

namespace App\Console\Commands;

use App\Models\AiSetting;
use App\Models\SaasTenant;
use Illuminate\Console\Command;

class SeedLogisticsAiSettings extends Command
{
    protected $signature = 'ai:seed-logistics {tenant_id? : Tenant ID (optional, defaults to default tenant)} {--enable : Enable AI bot after seed}';

    protected $description = 'Seed logistics-focused AI bot settings for a tenant';

    public function handle(): int
    {
        $tenantIdArg = $this->argument('tenant_id');
        $tenantId = is_numeric((string) $tenantIdArg) ? (int) $tenantIdArg : 0;

        if ($tenantId <= 0) {
            $tenantId = (int) (SaasTenant::query()->where('is_default', true)->value('id') ?? 0);
        }

        if ($tenantId <= 0) {
            $this->error('Tenant not found. Pass tenant_id explicitly.');
            return self::FAILURE;
        }

        $tenant = SaasTenant::query()->find($tenantId);
        if (!$tenant) {
            $this->error("Tenant {$tenantId} not found.");
            return self::FAILURE;
        }

        $endpoint = (string) config('ai.internal_endpoint', 'http://ai-agent:9000/reply');
        $enable = (bool) $this->option('enable');

        $systemPrompt = implode("\n", [
            'You are a logistics customer support AI assistant.',
            'Your first priority is shipment tracking and delivery updates.',
            'Never invent tracking details.',
            'If data is missing, ask one clear follow-up question.',
            'If customer asks for agent, immediately set handoff=true.',
            'If request is outside logistics operations, set handoff=true.',
            'Keep answers short, clear, and practical.',
        ]);

        $businessContext = implode("\n", [
            'Business type: Logistics / Delivery operations.',
            'Capabilities: shipment status, ETA, last checkpoint, escalation.',
            'Main channel: WhatsApp inbound customer support.',
            'Return structured tracking summary when possible.',
        ]);

        $setting = AiSetting::query()
            ->withoutGlobalScope('tenant')
            ->firstOrNew(['tenant_id' => $tenantId]);

        $setting->fill([
            'tenant_id' => $tenantId,
            'enabled' => $enable ? true : (bool) ($setting->enabled ?? false),
            'provider' => 'internal',
            'model' => 'llama3.2:3b',
            'endpoint_url' => $endpoint,
            'confidence_threshold' => 0.70,
            'handoff_on_low_confidence' => true,
            'max_auto_replies' => 2,
            'system_prompt' => $systemPrompt,
            'business_context' => $businessContext,
            'allowed_topics' => [
                'shipment tracking',
                'delivery ETA',
                'delivery delay reasons',
                'failed delivery follow-up',
                'reschedule guidance',
            ],
            'blocked_topics' => [
                'payments',
                'legal advice',
                'medical advice',
                'off-topic requests',
            ],
        ]);
        $setting->save();

        $this->info('Seeded logistics AI settings successfully.');
        $this->line("Tenant: {$tenant->name} (#{$tenantId})");
        $this->line("Endpoint: {$endpoint}");
        $this->line('Enabled: ' . ($setting->enabled ? 'yes' : 'no') . ' (use --enable to turn on during seed)');

        return self::SUCCESS;
    }
}
