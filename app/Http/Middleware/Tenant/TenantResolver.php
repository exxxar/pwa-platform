<?php

namespace App\Http\Middleware\Tenant;

use App\Models\Tenant\Tenant;
use App\Models\Tenant\TenantDomain;
use Closure;
use Illuminate\Http\Request;

class TenantResolver
{
    private array $pathTenantHosts = [
        'mypwa.ru',
        '127.0.0.1',
        'localhost',
        'pwa-platform.test',
    ];

    public function handle(Request $request, Closure $next)
    {
        app()->forgetInstance('tenant');
        $request->attributes->remove('tenant');

        $host = $this->normalizeHost($request->getHost());

        $systemDomains = array_map(
            fn ($domain) => $this->normalizeHost($domain),
            config('tenant_domains.system_domains', [])
        );

        $isDebug = (bool) config('app.debug');

        $isPathTenantRequest = in_array($host, $this->pathTenantHosts, true)
            && $request->segment(1) === 't'
            && filled($request->segment(2));

        /*
         * 1. Сначала проверяем tenant_domains.
         *
         * Если запись существует, она имеет приоритет над конфигом.
         * Неактивный домен не должен повторно включаться через config.
         */
        $domainRecord = TenantDomain::query()
            ->where('domain', $host)
            ->with('tenant')
            ->first();

        if ($domainRecord) {
            abort_unless(
                $domainRecord->is_active && $domainRecord->tenant,
                404,
                'Tenant domain is inactive or tenant not found'
            );

            return $this->setTenant(
                $request,
                $domainRecord->tenant,
                $next
            );
        }

        /*
         * 2. Если в БД домен не найден, проверяем старый config.
         */
        $configuredTenant = $this->resolveConfiguredDomain($host);

        if ($configuredTenant) {
            return $this->setTenant(
                $request,
                $configuredTenant,
                $next
            );
        }

        /*
         * 3. Системные домены пропускаем,
         * если это не запрос вида /t/{slug}.
         */
        if (
            in_array($host, $systemDomains, true)
            && !$isPathTenantRequest
            && !$isDebug
        ) {
            return $next($request);
        }

        /*
         * 4. Локальная отладка.
         * Для системных path-based адресов оставляем обычную
         * обработку /t/{slug}.
         */
        if ($isDebug && !$isPathTenantRequest) {
            $tenantSlug = config('tenant_domains.test_pwa_name')
                ?: env('TEST_PWA_NAME', 'test');

            $tenant = Tenant::where('slug', $tenantSlug)->first();
        } else {
            $tenant = $this->resolveTenant($request, $host);
        }

        abort_unless($tenant, 404, 'Tenant not found');

        return $this->setTenant($request, $tenant, $next);
    }

    /**
     * Поиск тенанта по старому config/tenant_domains.php.
     */
    private function resolveConfiguredDomain(string $host): ?Tenant
    {
        $mapping = config('tenant_domains.domain_mapping', []);

        foreach ($mapping as $domain => $slug) {
            if ($this->normalizeHost($domain) !== $host) {
                continue;
            }

            return Tenant::where('slug', $slug)->first();
        }

        return null;
    }

    /**
     * Устанавливаем текущего тенанта в приложение и Request.
     */
    private function setTenant(
        Request $request,
        Tenant $tenant,
        Closure $next
    ) {
        if ($request->route()) {
            $request->route()->setParameter('tenant', $tenant->slug);
        }

        app()->instance('tenant', $tenant);

        $request->attributes->set('tenant', $tenant);

        return $next($request);
    }

    /**
     * Существующая логика определения тенанта.
     */
    private function resolveTenant(
        Request $request,
        string $host
    ): ?Tenant {
        // 1. Тенант в URL: /t/{slug}
        if (
            in_array($host, $this->pathTenantHosts, true)
            && $request->segment(1) === 't'
        ) {
            $slug = $request->segment(2);

            if (!$slug || !preg_match('/^[a-zA-Z0-9_-]+$/', $slug)) {
                return null;
            }

            return Tenant::where('slug', $slug)->first();
        }

        // 2. Поддомены.
        if (!filter_var($host, FILTER_VALIDATE_IP)) {
            $parts = explode('.', $host);

            if (count($parts) > 2) {
                $slug = $parts[0];

                $tenant = Tenant::where('slug', $slug)->first();

                if ($tenant) {
                    return $tenant;
                }
            }
        }

        // 3. Fallback: первый сегмент URL.
        $slug = $request->segment(1);

        return $slug
            ? Tenant::where('slug', $slug)->first()
            : null;
    }

    /**
     * Приводим домен к единому виду.
     * Кириллические домены преобразуются в Punycode.
     */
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
