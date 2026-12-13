<?php

namespace App\Http\Middleware\Tenant;

use App\Models\Tenant\Tenant;
use App\Models\Tenant\TenantUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class TenantResolver
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();
        $systemDomains = config('tenant_domains.system_domains', []);

        $routeTenant = $request->route('tenant');
        $tenant = null;

        // 1. Явный параметр маршрута: /t/{tenant}
        if (is_string($routeTenant) && $routeTenant !== '') {
            $tenant = Tenant::query()
                ->where('slug', $routeTenant)
                ->first();
        }

        // 2. Собственный домен из domain_mapping.
        if (!$tenant) {
            $customDomains = config('tenant_domains.domain_mapping', []);
            $mappedSlug = $customDomains[$host] ?? null;

            if (is_string($mappedSlug) && $mappedSlug !== '') {
                $tenant = Tenant::query()
                    ->where('slug', $mappedSlug)
                    ->first();
            }
        }

        // 3. Поддомен: {tenant}.mydomain.ru.
        if (!$tenant && !in_array($host, $systemDomains, true)) {
            if (!filter_var($host, FILTER_VALIDATE_IP)) {
                $parts = explode('.', $host);

                if (count($parts) > 2) {
                    $tenant = Tenant::query()
                        ->where('slug', $parts[0])
                        ->first();
                }
            }
        }

        // 4. Интеграционный заголовок.
        if (!$tenant) {
            $tenant = $this->resolveFromIntegrationHeader($request);
        }

        // 5. Старый формат URL: /{tenant}/...
        if (!$tenant && !in_array($host, $systemDomains, true)) {
            $slug = $request->segment(1);

            if ($slug && $slug !== 't') {
                $tenant = Tenant::query()
                    ->where('slug', $slug)
                    ->first();
            }
        }

        // 6. Локальный fallback.
        if (!$tenant && config('app.debug')) {
            $testSlug = config('tenant.test_slug')
                ?: env('TEST_PWA_NAME', 'test');

            if ($testSlug) {
                $tenant = Tenant::query()
                    ->where('slug', $testSlug)
                    ->first();
            }
        }

        // 7. Если тенант не найден — направляем на создание.
        if (!$tenant) {
            $routeName = $request->route()?->getName();

            Log::debug('TenantResolver: tenant was not resolved', [
                'host' => $host,
                'path' => $request->path(),
                'route_name' => $routeName,
                'route_tenant' => $routeTenant,
                'has_integration_header' => $request->hasHeader('X-Integration-Auth'),
            ]);

            // Не допускаем бесконечный редирект на страницу создания.
            if ($routeName === 'tenant.create') {
                return $next($request);
            }

            // Для API-запросов возвращаем JSON-ошибку.
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Тенант не определён',
                    'redirect' => Route::has('tenant.create')
                        ? route('tenant.create')
                        : null,
                ], 404);
            }

            if (Route::has('tenant.create')) {
                return redirect()->route('tenant.create');
            }

            abort(404, 'Тенант не определён. Маршрут tenant.create не зарегистрирован.');
        }

        // 8. Сохраняем единый контекст тенанта.
        if ($request->route() && $request->route('tenant')) {
            $request->route()->setParameter('tenant', $tenant->slug);
        }

        app()->instance('tenant', $tenant);

        $request->attributes->set('tenant', $tenant);
        $request->tenant = $tenant;

        return $next($request);
    }

    /**
     * Разрешение тенанта через X-Integration-Auth.
     *
     * Формат: base64("tenant_id:user_uuid")
     */
    private function resolveFromIntegrationHeader(Request $request): ?Tenant
    {
        $header = $request->header('X-Integration-Auth');

        if (!is_string($header) || $header === '') {
            return null;
        }

        $decoded = base64_decode($header, true);

        if ($decoded === false || !str_contains($decoded, ':')) {
            return null;
        }

        [$tenantId, $userUuid] = explode(':', $decoded, 2);

        if (!ctype_digit($tenantId) || trim($userUuid) === '') {
            return null;
        }

        // Ищем тенанта.
        $tenant = Tenant::query()->find((int) $tenantId);

        if (!$tenant) {
            return null;
        }

        // Проверяем, что UUID принадлежит указанному тенанту.
        $userExists = TenantUser::query()
            ->where('tenant_id', $tenant->id)
            ->where('uuid', $userUuid)
            ->exists();

        if (!$userExists) {
            Log::warning('TenantResolver: invalid X-Integration-Auth context', [
                'tenant_id' => $tenant->id,
            ]);

            return null;
        }

        return $tenant;
    }
}
