<?php

use App\Models\Organization;
use App\Models\BillingInvoice;
use App\Models\BookingContract;
use App\Models\FinanceLedgerEntry;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Models\InAppNotification;
use App\Models\IdentityClient;
use App\Models\MarketingPost;
use App\Models\SocialPost;
use App\Models\AiProvider;
use App\Models\AiAgent;
use App\Models\AiKnowledgeSource;
use App\Models\AutomationWorkflow;
use App\Models\MarketingCampaign;
use App\Models\SocialAccount;
use App\Services\BackupService;
use App\Services\NotificationDispatcher;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

Artisan::command('maestro:expire-rental-holds', function (\App\Services\RentalHoldService $holds) {
    $count = $holds->expireDue();
    $this->info("Expired {$count} rental hold(s).");
})->purpose('Release expired, unconfirmed Maestro rental holds');
Schedule::command('maestro:expire-rental-holds')->everyMinute()->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('logisti:platform-admin {email} {--name=Platform Administrator} {--password=}', function () {
    $email = strtolower((string) $this->argument('email'));
    $password = (string) ($this->option('password') ?: $this->secret('Password (minimum 12 characters)'));
    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
        $this->error('Provide a valid email and a password of at least 12 characters.');

        return 1;
    }

    [$user, $organization] = DB::transaction(function () use ($email, $password): array {
        $user = User::updateOrCreate(['email' => $email], ['name' => (string) $this->option('name'), 'password' => $password, 'locale' => 'en', 'timezone' => 'Asia/Dubai']);
        $organization = Organization::firstOrCreate(['type' => 'platform'], ['name' => 'LOGISTI Platform', 'status' => 'active']);
        $organization->memberships()->updateOrCreate(['user_id' => $user->id], ['status' => 'active', 'role_key' => 'platform_admin']);

        return [$user, $organization];
    });
    $this->info("Platform administrator ready: {$user->email} ({$organization->public_id})");

    return 0;
})->purpose('Create or update the initial LOGISTI platform administrator');

Artisan::command('logisti:identity-client {key} {name} {redirect_uri?}', function () {
    $key = strtolower(trim((string) $this->argument('key')));
    $redirectUri = $this->argument('redirect_uri');
    if (! preg_match('/^[a-z0-9][a-z0-9._-]{1,79}$/', $key)) {
        $this->error('Client key must use lowercase letters, numbers, dots, underscores or hyphens.');

        return 1;
    }
    if ($redirectUri && ! filter_var($redirectUri, FILTER_VALIDATE_URL)) {
        $this->error('The redirect URI must be a valid URL.');

        return 1;
    }
    $secret = Str::random(64);
    $client = IdentityClient::updateOrCreate(['key' => $key], [
        'name' => (string) $this->argument('name'),
        'secret_hash' => Hash::make($secret),
        'redirect_uris' => $redirectUri ? [$redirectUri] : [],
        'scopes' => ['identity:read'],
        'active' => true,
    ]);
    $this->info("Identity client ready: {$client->key} ({$client->public_id})");
    $this->warn('Store this client secret securely; it will not be shown again:');
    $this->line($secret);

    return 0;
})->purpose('Create or rotate a central identity application client secret');

Artisan::command('logisti:backup {--force}', function (BackupService $backups) {
    $settings = PlatformSetting::query()->where('group', 'backups')->where('key', 'configuration')->first()?->value;
    if (! ($settings['enabled'] ?? false) && ! $this->option('force')) {
        $this->comment('Scheduled backups are disabled.');

        return 0;
    }
    $run = $backups->run();
    $this->{$run->status === 'completed' ? 'info' : 'error'}("Backup {$run->public_id}: {$run->status}");

    return $run->status === 'completed' ? 0 : 1;
})->purpose('Create a tracked LOGISTI PostgreSQL backup');

Artisan::command('logisti:notifications:dispatch {--limit=100}', function (NotificationDispatcher $dispatcher) {
    $result = $dispatcher->dispatch((int) $this->option('limit'));
    $this->info("Processed {$result['processed']} events and created {$result['deliveries']} deliveries.");

    return 0;
})->purpose('Dispatch customer notifications from the transactional outbox');

Artisan::command('logisti:billing:generate {--force}', function () {
    $today = now()->startOfDay();
    $contracts = BookingContract::query()->where('status', 'active')->whereNotNull('next_invoice_date')->whereDate('next_invoice_date', '<=', $today)->get();
    $created = 0;
    foreach ($contracts as $contract) {
        $periodStart = Carbon::parse($contract->next_invoice_date)->startOfDay();
        $periodEnd = $periodStart->copy()->addMonth()->subDay();
        $taxRate = (float) ($contract->terms['tax_rate'] ?? 5);
        $subtotal = (float) $contract->recurring_amount;
        $tax = round($subtotal * $taxRate / 100, 2);
        $total = round($subtotal + $tax, 2);
        $invoice = BillingInvoice::firstOrCreate(
            ['contract_id' => $contract->id, 'period_start' => $periodStart->toDateString(), 'period_end' => $periodEnd->toDateString()],
            ['booking_id' => $contract->booking_id, 'number' => 'INV-'.now()->format('Ym').'-'.Str::upper(Str::random(6)), 'due_date' => $periodStart->copy()->addDays((int) $contract->grace_days)->toDateString(), 'status' => 'issued', 'subtotal' => $subtotal, 'tax_amount' => $tax, 'discount_amount' => 0, 'total_amount' => $total, 'amount_paid' => 0, 'currency' => $contract->currency, 'issued_at' => now(), 'metadata' => ['generated_by' => 'logisti:billing:generate']]
        );
        if ($invoice->wasRecentlyCreated) {
            FinanceLedgerEntry::firstOrCreate(['reference' => $invoice->number.':charge'], ['booking_id' => $contract->booking_id, 'contract_id' => $contract->id, 'invoice_id' => $invoice->id, 'organization_id' => $contract->customer_organization_id, 'entry_type' => 'charge', 'direction' => 'debit', 'amount' => $total, 'currency' => $contract->currency, 'description' => 'Recurring warehouse invoice charge', 'metadata' => ['period_start' => $periodStart->toDateString(), 'period_end' => $periodEnd->toDateString()], 'created_by' => null]);
            $created++;
        }
        $contract->update(['next_invoice_date' => $periodEnd->copy()->addDay()->toDateString()]);
    }
    $this->info("Generated {$created} recurring invoice(s).");

    return 0;
})->purpose('Generate idempotent recurring warehouse invoices and ledger charges');

Artisan::command('logisti:documents:expiry-reminders {--days=30}', function () {
    $horizon = now()->addDays(max(1, (int) $this->option('days')))->toDateString();
    $today = now()->toDateString();
    $documents = DB::table('supplier_documents')
        ->join('warehouses', 'warehouses.id', '=', 'supplier_documents.warehouse_id')
        ->whereNotNull('supplier_documents.expires_at')
        ->whereDate('supplier_documents.expires_at', '>=', $today)
        ->whereDate('supplier_documents.expires_at', '<=', $horizon)
        ->whereIn('supplier_documents.status', ['pending', 'verified'])
        ->select('supplier_documents.*', 'warehouses.name as warehouse_name', 'warehouses.public_id as warehouse_public_id', 'warehouses.supplier_organization_id')
        ->get();
    $sent = 0;
    foreach ($documents as $document) {
        if ($document->last_expiry_reminder_at && Carbon::parse($document->last_expiry_reminder_at)->gt(now()->subDays(7))) {
            continue;
        }
        $userIds = DB::table('memberships')->where('organization_id', $document->supplier_organization_id)
            ->where('status', 'active')->pluck('user_id');
        foreach ($userIds as $userId) {
            InAppNotification::create([
                'user_id' => $userId,
                'event_name' => 'supplier.document.expiry',
                'title' => 'Supplier document expiring',
                'body' => "{$document->name} for {$document->warehouse_name} expires on {$document->expires_at}. Upload a renewed copy before expiry.",
                'deep_link' => '/supplier/warehouses/'.$document->warehouse_public_id,
                'data' => ['document_public_id' => $document->public_id, 'warehouse_id' => (string) $document->warehouse_public_id, 'expires_at' => (string) $document->expires_at],
                'expires_at' => Carbon::parse($document->expires_at)->endOfDay(),
            ]);
            $sent++;
        }
        DB::table('supplier_documents')->where('id', $document->id)->update(['last_expiry_reminder_at' => now(), 'updated_at' => now()]);
    }
    $this->info("Created {$sent} document expiry reminder(s).");

    return 0;
})->purpose('Notify supplier teams about documents expiring within the configured horizon');

Artisan::command('logisti:marketing:dispatch-scheduled {--limit=100}', function () {
    $posts = MarketingPost::query()
        ->where('status', 'scheduled')
        ->whereNotNull('scheduled_at')
        ->where('scheduled_at', '<=', now())
        ->orderBy('scheduled_at')
        ->limit(max(1, (int) $this->option('limit')))
        ->get();

    $queued = 0;
    foreach ($posts as $post) {
        $deduplicationKey = 'marketing.post.ready:'.$post->public_id;
        $inserted = DB::table('event_outbox')->insertOrIgnore([
            'id' => (string) Str::ulid(),
            'event_name' => 'marketing.post.ready',
            'event_version' => 1,
            'aggregate_type' => 'marketing_post',
            'aggregate_id' => (string) $post->public_id,
            'payload' => json_encode([
                'post_public_id' => $post->public_id,
                'title' => $post->title,
                'channel' => $post->channel,
                'campaign_id' => $post->campaign_id,
                'scheduled_at' => optional($post->scheduled_at)->toISOString(),
            ], JSON_THROW_ON_ERROR),
            'deduplication_key' => $deduplicationKey,
            'occurred_at' => now(),
            'available_at' => now(),
        ]);

        // Only transition after the outbox handoff succeeds (or was already present).
        if ($inserted || DB::table('event_outbox')->where('deduplication_key', $deduplicationKey)->exists()) {
            $post->update(['status' => 'queued']);
            $queued++;
        }
    }

    $this->info("Queued {$queued} scheduled marketing post(s) for provider delivery.");

    return 0;
})->purpose('Hand scheduled marketing posts to the auditable platform outbox');

Artisan::command('logisti:social:dispatch-scheduled {--limit=100}', function () {
    $posts = SocialPost::query()
        ->with('variants')
        ->where('status', 'scheduled')
        ->whereNotNull('scheduled_at')
        ->where('scheduled_at', '<=', now())
        ->orderBy('scheduled_at')
        ->limit(max(1, (int) $this->option('limit')))
        ->get();
    $demo = !config('rental.social_live');
    $published = 0;
    $handedOff = 0;
    foreach ($posts as $post) {
        if ($demo) {
            DB::transaction(function () use ($post): void {
                foreach ($post->variants as $variant) {
                    $attempt = (int) DB::table('social_publish_attempts')->where('social_post_variant_id', $variant->id)->max('attempt') + 1;
                    DB::table('social_publish_attempts')->insert([
                        'social_post_variant_id' => $variant->id,
                        'attempt' => $attempt,
                        'status' => 'simulated',
                        'response' => json_encode(['demo_mode' => true, 'scheduled_dispatch' => true]),
                        'attempted_at' => now(),
                    ]);
                    $variant->update(['status' => 'published', 'provider_post_id' => 'demo-'.$variant->id]);
                }
                $post->update(['status' => 'published', 'published_at' => now()]);
            });
            $published++;
            continue;
        }

        // Live posts are claimed and published by the dedicated provider dispatcher below.
    }
    if (! $demo) {
        $result = app(\App\Services\Social\ScheduledSocialPublisher::class)->dispatch((int) $this->option('limit'));
        $published += $result['published'];
        $handedOff = $result['failed'];
    }
    $this->info("Published {$published} social post(s); {$handedOff} failed and require review.");

    return 0;
})->purpose('Dispatch scheduled social posts with demo-safe publishing and provider handoff');

Artisan::command('logisti:ai:seed-demo', function () {
    $organization = Organization::query()->where('type', 'platform')->first();
    if (! $organization) { $this->error('Create the platform organization first.'); return 1; }
    $provider = AiProvider::updateOrCreate(['organization_id' => $organization->id, 'provider' => 'ollama', 'name' => 'LOGISTI Local Ollama'], ['model' => 'qwen2.5:7b', 'status' => 'active', 'is_default' => true, 'settings' => ['base_url' => 'http://host.docker.internal:11434', 'demo_seed' => true]]);
    $agents = [
        ['name' => 'LOGISTI Customer Concierge', 'slug' => 'logisti-customer-concierge', 'department_keys' => ['customer_support', 'sales'], 'system_prompt' => 'You are the LOGISTI customer concierge. Identify the customer, ask clear storage questions, and suggest the next safe step. Never invent availability, rates, approvals or payment status. Escalate commercial decisions to a human.'],
        ['name' => 'LOGISTI Booking Assistant', 'slug' => 'logisti-booking-assistant', 'department_keys' => ['bookings_payments'], 'system_prompt' => 'You are the LOGISTI booking assistant. Explain requirements, agreements and payment evidence. Never confirm a booking or approve a payment; prepare a review for a LOGISTI operator.'],
        ['name' => 'LOGISTI Supplier Desk', 'slug' => 'logisti-supplier-desk', 'department_keys' => ['supplier_relations'], 'system_prompt' => 'You are the LOGISTI supplier desk assistant. Help suppliers update listings, availability and documents. Never change rates or publish a listing without human approval.'],
    ];
    foreach ($agents as $data) AiAgent::updateOrCreate(['organization_id' => $organization->id, 'slug' => $data['slug']], $data + ['ai_provider_id' => $provider->id, 'model' => $provider->model, 'status' => 'active', 'tool_config' => ['do' => 'Classify, summarize, ask approved questions, suggest next actions.', 'dont' => 'Approve prices, payments, bookings, refunds or supplier documents.']]);
    $agentIds = AiAgent::where('organization_id', $organization->id)->pluck('id')->all();
    AiKnowledgeSource::updateOrCreate(['organization_id' => $organization->id, 'title' => 'LOGISTI safe operations policy'], ['source_type' => 'policy', 'status' => 'active', 'content' => 'Use published warehouse records only. Treat availability, rates, payment status and approvals as authoritative platform data. Escalate exceptions to a human operator.', 'agent_ids' => $agentIds]);
    $workflow = AutomationWorkflow::updateOrCreate(['organization_id' => $organization->id, 'slug' => 'whatsapp-logistics-intake'], ['name' => 'WhatsApp logistics intake', 'description' => 'Language selection, customer lookup, requirement collection, warehouse matching and human handoff.', 'trigger_type' => 'inbox.message.received', 'status' => 'active', 'definition' => ['nodes' => [['key' => 'whatsapp.ask_language'], ['key' => 'logisti.lookup_contact'], ['key' => 'whatsapp.ask_department'], ['key' => 'ai.collect_requirements'], ['key' => 'warehouse.match'], ['key' => 'crm.create_lead'], ['key' => 'department.handoff']], 'edges' => []]]);
    $this->info("Demo AI setup ready: {$provider->name}, ".count($agents).' agents, 1 knowledge policy and workflow '.$workflow->name.'.');
    return 0;
})->purpose('Seed idempotent demo-safe LOGISTI AI providers, agents, knowledge and workflows');

Artisan::command('logisti:marketing:seed-demo', function () {
    $admin = User::query()->whereHas('memberships', fn ($q) => $q->where('role_key', 'platform_admin'))->first() ?? User::query()->first();
    if (! $admin) { $this->error('Create an admin user first.'); return 1; }
    $campaign = MarketingCampaign::updateOrCreate(['slug' => 'dubai-cold-storage-demo'], ['name' => 'Dubai Cold Storage Demo', 'status' => 'active', 'channel' => 'social', 'source' => 'meta', 'medium' => 'organic_social', 'content' => 'cold-storage-carousel', 'budget' => 5000, 'settings' => ['demo_asset' => true], 'created_by' => $admin->id]);
    $facebook = SocialAccount::updateOrCreate(['provider' => 'facebook', 'provider_account_id' => 'demo-logisti-facebook-page'], ['name' => 'LOGISTI Demo Facebook Page', 'credential_reference' => 'env:DEMO_META_PAGE_TOKEN', 'status' => 'demo', 'created_by' => $admin->id]);
    $instagram = SocialAccount::updateOrCreate(['provider' => 'instagram', 'provider_account_id' => 'demo-logisti-instagram-business'], ['name' => 'LOGISTI Demo Instagram Business', 'credential_reference' => 'env:DEMO_META_INSTAGRAM_TOKEN', 'status' => 'demo', 'created_by' => $admin->id]);
    $link = '/warehouses?utm_source=meta&utm_medium=organic_social&utm_campaign='.$campaign->slug.'&utm_content=cold-storage-carousel';
    $post = SocialPost::firstOrCreate(['title' => 'Cold storage campaign — demo'], ['status' => 'draft', 'created_by' => $admin->id]);
    $post->variants()->updateOrCreate(['social_account_id' => $facebook->id], ['body' => 'Need temperature-controlled warehouse space in Dubai? Explore LOGISTI cold storage options and speak with our team.', 'link_url' => $link, 'status' => 'draft']);
    $post->variants()->updateOrCreate(['social_account_id' => $instagram->id], ['body' => 'Cold chain capacity for your next move. Explore LOGISTI warehouse options in Dubai. #LOGISTI #ColdStorage', 'link_url' => $link, 'status' => 'draft']);
    MarketingPost::firstOrCreate(['title' => 'Dubai cold storage WhatsApp follow-up'], ['campaign_id' => $campaign->id, 'channel' => 'whatsapp', 'subject' => null, 'body' => 'Hi {{name}}, LOGISTI has published cold storage options matching your Dubai requirement. Reply to continue with our team.', 'status' => 'draft', 'media' => ['demo_asset' => true], 'created_by' => $admin->id]);
    $this->info("Marketing demo ready: campaign {$campaign->slug}, Facebook and Instagram demo accounts, tracked social post and WhatsApp draft.");
    return 0;
})->purpose('Seed demo campaign, tracked social accounts and approval-ready marketing assets');

Schedule::command('logisti:notifications:dispatch')->everyMinute()->withoutOverlapping();
Schedule::command('logisti:marketing:dispatch-scheduled')->everyMinute()->withoutOverlapping();
Schedule::command('logisti:social:dispatch-scheduled')->everyMinute()->withoutOverlapping();
Schedule::command('logisti:billing:generate')->dailyAt('00:10')->withoutOverlapping();
Schedule::command('logisti:documents:expiry-reminders')->dailyAt('07:00')->withoutOverlapping();

try {
    $backupSchedule = PlatformSetting::query()->where('group', 'backups')->where('key', 'configuration')->first()?->value['schedule'] ?? '0 2 * * *';
    Schedule::command('logisti:backup')->cron($backupSchedule)->withoutOverlapping();
} catch (Throwable) {
    // Migrations and first boot can run before platform settings exist.
}

Artisan::command('logisti:prepare-support-ai', function () {
    $organization = Organization::query()->where('type', 'platform')->first();
    if (! $organization) { $this->error('Platform organization not found.'); return 1; }
    $provider = AiProvider::query()->where('organization_id', $organization->id)->where('provider', 'ollama')->where('status', 'active')->first();
    if (! $provider) { $this->error('An active Ollama provider is required.'); return 1; }
    $model = (string) config('ai.ollama.model');
    $slugs = ['logisti-customer-support-assistant', 'logisti-supplier-relations-assistant'];
    $agents = AiAgent::where('organization_id', $organization->id)->whereIn('slug', $slugs)->get();
    if ($agents->count() !== count($slugs)) { $this->error('Customer support and supplier AI agents must exist before configuration.'); return 1; }
    DB::transaction(function () use ($agents, $provider, $model): void {
        foreach ($agents as $agent) $agent->update(['ai_provider_id' => $provider->id, 'model' => $model, 'status' => 'active']);
    });
    $this->info('Customer and supplier AI agents configured for the environment Ollama model: '.$model);
    return 0;
})->purpose('Configure existing support AI agents for the environment model');

Artisan::command('logisti:prepare-sales-ai', function () {
    $organization = Organization::query()->where('type', 'platform')->first();
    if (! $organization) { $this->error('Platform organization not found.'); return 1; }
    $provider = AiProvider::query()->where('organization_id', $organization->id)->where('provider', 'ollama')->where('status', 'active')->first();
    $agent = AiAgent::query()->where('organization_id', $organization->id)->where('slug', 'logisti-sales-assistant')->first();
    if (! $provider || ! $agent) { $this->error('An active Ollama provider and Sales AI agent are required.'); return 1; }
    $agent->update(['ai_provider_id' => $provider->id, 'model' => (string) config('ai.ollama.model'), 'status' => 'active']);
    $this->info('Sales AI configured for the environment Ollama model.');
    return 0;
})->purpose('Configure the Sales assistant for the environment model');
