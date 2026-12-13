<?php

namespace App\Http\Middleware\Tenant;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Log;

class TenantContext
{
    public function handle(Request $request, Closure $next)
    {
        $host = $request->getHost();

        URL::forceScheme('https');
        URL::forceRootUrl("https://{$host}");

        Log::debug('TENANT CONTEXT CHECK', [
            'tenant_bound' => app()->bound('tenant'),
            'container_tenant' => app()->bound('tenant')
                ? app('tenant')?->id
                : null,
            'request_tenant' => $request->attributes->get('tenant')?->id,
            'route_tenant' => $request->route('tenant'),
            'host' => $host,
        ]);

        return $next($request);
    }
}
