<?php

namespace App\Providers;

use App\Models\Message;
use App\Models\SaasPlan;
use App\Models\SaasPlanFeature;
use App\Models\SaasTenant;
use App\Models\SaasTenantFeatureOverride;
use App\Models\SaasTenantSubscription;
use App\Observers\MessageObserver;
use App\Observers\SaasAuditObserver;
use App\Services\AuditLogService;
use App\Services\Auth\PermissionService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TenantContext::class, fn () => new TenantContext());
        $this->app->singleton(PermissionService::class, fn () => new PermissionService());
        $this->app->singleton(AuditLogService::class, fn () => new AuditLogService());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(\App\Models\Contact::class, \App\Policies\ContactPolicy::class);
        Gate::policy(\App\Models\ContactNote::class, \App\Policies\ContactNotePolicy::class);
        Gate::policy(\App\Models\ContactOptIn::class, \App\Policies\ContactOptInPolicy::class);
        Gate::policy(\App\Models\CrmLead::class, \App\Policies\CrmLeadPolicy::class);
        Gate::policy(\App\Models\CrmActivity::class, \App\Policies\CrmActivityPolicy::class);
        Message::observe(MessageObserver::class);
        SaasTenant::observe(SaasAuditObserver::class);
        SaasPlan::observe(SaasAuditObserver::class);
        SaasPlanFeature::observe(SaasAuditObserver::class);
        SaasTenantSubscription::observe(SaasAuditObserver::class);
        SaasTenantFeatureOverride::observe(SaasAuditObserver::class);
    }
}
