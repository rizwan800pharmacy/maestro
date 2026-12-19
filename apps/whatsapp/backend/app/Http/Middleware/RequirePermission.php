<?php

namespace App\Http\Middleware;

use App\Services\Auth\PermissionService;
use Closure;
use Illuminate\Http\Request;

class RequirePermission
{
    public function __construct(
        private readonly PermissionService $permissionService
    ) {
    }

    public function handle(Request $request, Closure $next, string $permission)
    {
        if (!$this->permissionService->hasPermission($request->user(), $permission)) {
            return response()->json([
                'message' => 'Forbidden.',
                'permission' => $permission,
            ], 403);
        }

        return $next($request);
    }
}
