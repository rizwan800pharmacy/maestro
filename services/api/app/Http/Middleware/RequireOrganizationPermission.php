<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireOrganizationPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $organizationId = $request->header('X-Organization-ID');
        if (! $organizationId) {
            return new JsonResponse(['message' => 'X-Organization-ID header is required.'], 400);
        }

        $membership = $request->user()->memberships()
            ->where('status', 'active')
            ->whereHas('organization', fn ($query) => $query->where('public_id', $organizationId)->where('status', 'active'))
            ->with('organization')
            ->first();

        if (! $membership || ! $membership->hasPermission($permission)) {
            return new JsonResponse(['message' => 'This action is not authorized for the selected organization.'], 403);
        }

        $request->attributes->set('organization', $membership->organization);
        $request->attributes->set('membership', $membership);

        return $next($request);
    }
}
