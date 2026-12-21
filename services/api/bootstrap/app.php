<?php

use App\Http\Middleware\RequireOrganizationPermission;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/login');
        $middleware->api(prepend: [\App\Http\Middleware\RestrictMaestroCustomerTokens::class,\App\Http\Middleware\RecordMaestroChannelHeaders::class]);
        $middleware->alias(['organization.permission' => RequireOrganizationPermission::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request, Throwable $exception) => $request->is('api/*') || $request->expectsJson());
        $exceptions->render(function (QueryException $exception, Request $request) {
            if ($request->is('api/*') && $exception->getCode() === '23P01' && str_contains($exception->getMessage(), 'rental_season_no_overlap')) {
                return response()->json(['message' => 'Seasonal dates overlap an existing active rate.', 'errors' => ['start_date' => ['Seasonal dates overlap an existing active rate.']]], 422);
            }
            if ($request->is('api/*') && $exception->getCode() === '23P01'
                && str_contains($exception->getMessage(), 'rental_allocations_no_overlap')) {
                return response()->json([
                    'message' => 'This vehicle is unavailable for those dates. Please choose another vehicle or date range.',
                    'errors' => ['vehicle_id' => ['This vehicle is unavailable for those dates.']],
                ], 422);
            }
        });
    })->create();
