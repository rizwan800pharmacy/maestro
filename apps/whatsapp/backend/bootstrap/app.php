<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;
use Illuminate\Http\Middleware\HandleCors;



return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        channels: __DIR__.'/../routes/channels.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
        $middleware->append(HandleCors::class);
        $middleware->appendToGroup('api', EnsureFrontendRequestsAreStateful::class);
        // Resolve tenant AFTER Sanctum stateful middleware so request user can be resolved first.
        $middleware->appendToGroup('api', \App\Http\Middleware\ResolveTenantContext::class);
        $middleware->redirectGuestsTo(function (Request $request) {
            // Never redirect API guests to a web login route; let API return 401 JSON.
            if ($request->is('api/*')) {
                return null;
            }

            return '/owner';
        });
    
    	$middleware->alias([
            'admin' => \App\Http\Middleware\AdminOnly::class,
        	 'api.key' => \App\Http\Middleware\ApiKeyMiddleware::class,
            'tenant.resolve' => \App\Http\Middleware\ResolveTenantContext::class,
            'requireFeature' => \App\Http\Middleware\RequireFeature::class,
            'requirePermission' => \App\Http\Middleware\RequirePermission::class,
            'webhook.signature' => \App\Http\Middleware\VerifyWhatsAppWebhookSignature::class,
            'webhook.rate_limit' => \App\Http\Middleware\RateLimitWhatsAppWebhook::class,
        ]);
    	
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Prevent API auth failures from trying to redirect to a missing web login route.
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
        });
    })->create();
