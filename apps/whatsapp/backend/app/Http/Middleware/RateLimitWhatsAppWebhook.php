<?php

namespace App\Http\Middleware;

use App\Services\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class RateLimitWhatsAppWebhook
{
    public function __construct(
        private readonly TenantContext $tenantContext
    ) {
    }

    public function handle(Request $request, Closure $next)
    {
        $limitPerMinute = (int) config('wa.webhook_rate_limit_per_minute', 120);
        $limitPerMinute = $limitPerMinute > 0 ? $limitPerMinute : 120;

        $payload = json_decode($request->getContent(), true) ?: [];
        $from = (string) data_get($payload, 'entry.0.changes.0.value.messages.0.from', '');
        $recipient = (string) data_get($payload, 'entry.0.changes.0.value.statuses.0.recipient_id', '');
        $source = $from !== '' ? $from : ($recipient !== '' ? $recipient : ($request->ip() ?? 'unknown'));

        $tenantId = (int) ($this->tenantContext->tenantId() ?: 0);
        $key = "wa_webhook:tenant:{$tenantId}:source:{$source}";

        if (RateLimiter::tooManyAttempts($key, $limitPerMinute)) {
            return response()->json([
                'message' => 'Webhook rate limit exceeded.',
            ], 429);
        }

        RateLimiter::hit($key, 60);

        return $next($request);
    }
}

