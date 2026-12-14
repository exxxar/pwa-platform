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
        $host = strtolower($request->getHost());

        // Локальные адреса, для которых HTTPS не принудителен
        $isLocalhost = in_array($host, [
                'localhost',
                '127.0.0.1',
                '::1',
            ], true) || str_ends_with($host, '.localhost');

        if ($isLocalhost) {
            // Для localhost сохраняем HTTP
            URL::forceScheme('http');
            URL::forceRootUrl("http://{$host}");
        } else {
            // Для остальных доменов используем HTTPS
            URL::forceScheme('https');
            URL::forceRootUrl("https://{$host}");
        }

        Log::debug('TENANT CONTEXT CHECK', [
            'tenant_bound' => app()->bound('tenant'),
            'container_tenant' => app()->bound('tenant')
                ? app('tenant')?->id
                : null,
            'request_tenant' => $request->attributes->get('tenant')?->id,
            'route_tenant' => $request->route('tenant'),
            'host' => $host,
            'is_localhost' => $isLocalhost,
            'scheme' => $isLocalhost ? 'http' : 'https',
        ]);

        return $next($request);
    }
}
