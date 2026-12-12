<?php

namespace App\Http\Middleware\Tenant;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class TenantContext
{
    private array $pathHosts = [
        'mypwa.ru',
        '127.0.0.1',
        'localhost',
        'pwa-platform.test',
    ];

    public function handle(Request $request, Closure $next)
    {
        $tenant = app()->bound('tenant')
            ? app('tenant')
            : null;

        $baseUrl = $request->getSchemeAndHttpHost();

        $host = $this->normalizeHost($request->getHost());

        $pathPrefix = '';

        /*
         * Префикс /t/{slug} добавляем только для системных
         * path-based доменов.
         *
         * На кастомных доменах URL остаются без префикса.
         */
        if (
            $tenant
            && in_array($host, $this->pathHosts, true)
            && $request->segment(1) === 't'
        ) {
            $pathPrefix = '/t/' . rawurlencode($tenant->slug);
        }

        URL::forceScheme($request->getScheme());

        URL::forceRootUrl($baseUrl . $pathPrefix);

        return $next($request);
    }

    private function normalizeHost(string $host): string
    {
        $host = strtolower(rtrim(trim($host), '.'));

        if (function_exists('idn_to_ascii')) {
            $ascii = idn_to_ascii(
                $host,
                IDNA_DEFAULT,
                INTL_IDNA_VARIANT_UTS46
            );

            if ($ascii !== false) {
                $host = strtolower($ascii);
            }
        }

        return $host;
    }
}
