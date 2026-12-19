<?php

namespace App\Http\Middleware;

use App\Services\FeatureGate;
use Closure;
use Illuminate\Http\Request;

class RequireFeature
{
    public function __construct(
        private readonly FeatureGate $featureGate
    ) {
    }

    public function handle(Request $request, Closure $next, string $featureKey)
    {
        $user = $request->user();
        if ($user && !empty($user->is_super_admin)) {
            return $next($request);
        }

        if (!$this->featureGate->isEnabled($featureKey)) {
            return response()->json([
                'message' => 'Feature disabled for this tenant.',
                'feature_key' => $featureKey,
            ], 403);
        }

        return $next($request);
    }
}
