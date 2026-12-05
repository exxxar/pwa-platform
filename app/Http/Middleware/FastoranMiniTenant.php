<?php

namespace App\Http\Middleware;

use App\Models\Tenant\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FastoranMiniTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenantId = config('fastoran_mini.tenant_id');

        if (!$tenantId) {
            return response()->json([
                'message' => 'Fastoran Mini is not configured: FASTORAN_MINI_TENANT_ID is empty.',
            ], 503);
        }

        $tenant = Tenant::query()
            ->whereKey($tenantId)
            ->where('is_active', true)
            ->first();

        if (!$tenant) {
            return response()->json(['message' => 'Configured tenant was not found or is inactive.'], 503);
        }

        app()->instance('tenant', $tenant);
        $request->attributes->set('tenant', $tenant);

        return $next($request);
    }
}
