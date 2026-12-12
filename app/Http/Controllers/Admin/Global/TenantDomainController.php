<?php

namespace App\Http\Controllers\Admin\Global;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Tenant;
use App\Models\Tenant\TenantDomain;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class TenantDomainController extends Controller
{
    /**
     * Список доменов и тенантов.
     */
    public function index(Request $request)
    {
        $query = TenantDomain::query()
            ->with(['tenant:id,name,slug'])
            ->orderByDesc('is_primary')
            ->orderBy('domain');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('domain', 'like', "%{$search}%")
                    ->orWhereHas('tenant', function ($tenantQuery) use ($search) {
                        $tenantQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('slug', 'like', "%{$search}%");
                    });
            });
        }

        $domains = $query->paginate(
            min(max((int) $request->input('per_page', 25), 1), 100)
        );

        $tenants = Tenant::query()
            ->select('id', 'name', 'slug')
            ->orderBy('name')
            ->get();

        return response()->json([
            'domains' => $domains,
            'tenants' => $tenants,
        ]);
    }

    /**
     * Создание домена и привязка к тенанту.
     */
    public function store(Request $request)
    {
        $domain = $this->normalizeDomain($request->input('domain'));

        $data = Validator::make([
            'tenant_id' => $request->input('tenant_id'),
            'domain' => $domain,
            'is_primary' => $request->boolean('is_primary'),
            'is_active' => $request->boolean('is_active', true),
        ], [
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
            'domain' => [
                'required',
                'string',
                'max:253',
                'regex:/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(?:\.(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?))+$/',
                'unique:tenant_domains,domain',
            ],
            'is_primary' => ['boolean'],
            'is_active' => ['boolean'],
        ])->validate();

        $tenant = Tenant::findOrFail($data['tenant_id']);

        $domainRecord = DB::transaction(function () use ($tenant, $data) {
            // Основным может быть только активный домен.
            if ($data['is_primary'] && !$data['is_active']) {
                throw ValidationException::withMessages([
                    'is_primary' => 'Нельзя назначить основной домен неактивным.',
                ]);
            }

            if ($data['is_primary']) {
                TenantDomain::where('tenant_id', $tenant->id)
                    ->update(['is_primary' => false]);
            }

            // Если у тенанта ещё нет основного домена,
            // первый активный домен назначаем основным.
            $hasPrimary = TenantDomain::where('tenant_id', $tenant->id)
                ->where('is_primary', true)
                ->exists();

            return TenantDomain::create([
                'tenant_id' => $tenant->id,
                'domain' => $data['domain'],
                'is_primary' => $data['is_primary']
                    || (!$hasPrimary && $data['is_active']),
                'is_active' => $data['is_active'],
            ]);
        });

        return response()->json([
            'message' => 'Домен успешно привязан к тенанту.',
            'domain' => $domainRecord->load('tenant:id,name,slug'),
        ], 201);
    }

    /**
     * Назначить домен основным.
     */
    public function setPrimary(TenantDomain $tenantDomain)
    {
        if (!$tenantDomain->is_active) {
            return response()->json([
                'message' => 'Нельзя назначить основным отключённый домен.',
            ], 422);
        }

        DB::transaction(function () use ($tenantDomain) {
            TenantDomain::where('tenant_id', $tenantDomain->tenant_id)
                ->update(['is_primary' => false]);

            $tenantDomain->update(['is_primary' => true]);
        });

        return response()->json([
            'message' => 'Основной домен изменён.',
            'domain' => $tenantDomain->fresh()->load('tenant:id,name,slug'),
        ]);
    }

    /**
     * Изменить параметры домена.
     * Страница использует этот метод для включения и отключения.
     */
    public function update(Request $request, TenantDomain $tenantDomain)
    {
        $data = $request->validate([
            'is_active' => ['sometimes', 'boolean'],
            'is_primary' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($tenantDomain, $data) {
            $isActive = $data['is_active'] ?? $tenantDomain->is_active;
            $isPrimary = $data['is_primary'] ?? $tenantDomain->is_primary;

            if ($isPrimary && !$isActive) {
                throw ValidationException::withMessages([
                    'is_primary' => 'Неактивный домен не может быть основным.',
                ]);
            }

            if ($isPrimary) {
                TenantDomain::where('tenant_id', $tenantDomain->tenant_id)
                    ->where('id', '!=', $tenantDomain->id)
                    ->update(['is_primary' => false]);
            }

            $tenantDomain->update([
                'is_active' => $isActive,
                'is_primary' => $isPrimary,
            ]);

            // Если отключили основной домен — назначаем другой активный.
            if (!$isActive && $tenantDomain->is_primary) {
                $tenantDomain->update(['is_primary' => false]);

                $replacement = TenantDomain::where('tenant_id', $tenantDomain->tenant_id)
                    ->where('is_active', true)
                    ->where('id', '!=', $tenantDomain->id)
                    ->orderByDesc('is_primary')
                    ->orderBy('id')
                    ->first();

                if ($replacement) {
                    $replacement->update(['is_primary' => true]);
                }
            }
        });

        return response()->json([
            'message' => 'Настройки домена обновлены.',
            'domain' => $tenantDomain->fresh()->load('tenant:id,name,slug'),
        ]);
    }

    /**
     * Удалить привязку домена.
     */
    public function destroy(TenantDomain $tenantDomain)
    {
        DB::transaction(function () use ($tenantDomain) {
            $tenantId = $tenantDomain->tenant_id;
            $wasPrimary = $tenantDomain->is_primary;

            $tenantDomain->delete();

            if ($wasPrimary) {
                $replacement = TenantDomain::where('tenant_id', $tenantId)
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->first();

                if ($replacement) {
                    $replacement->update(['is_primary' => true]);
                }
            }
        });

        return response()->json([
            'message' => 'Привязка домена удалена.',
        ]);
    }

    /**
     * Приведение домена к единому формату.
     * Кириллические домены сохраняются в базе в Punycode.
     */
    private function normalizeDomain(?string $value): string
    {
        $domain = trim(mb_strtolower((string) $value));

        // Не принимаем URL, порты, пути и протоколы.
        if (
            $domain === '' ||
            preg_match('~[/:?#@\s]~u', $domain)
        ) {
            throw ValidationException::withMessages([
                'domain' => 'Укажите только доменное имя без протокола, порта и пути.',
            ]);
        }

        $domain = rtrim($domain, '.');

        if (function_exists('idn_to_ascii')) {
            $ascii = idn_to_ascii(
                $domain,
                IDNA_DEFAULT,
                INTL_IDNA_VARIANT_UTS46
            );

            if ($ascii === false) {
                throw ValidationException::withMessages([
                    'domain' => 'Не удалось преобразовать домен в корректный формат.',
                ]);
            }

            $domain = strtolower($ascii);
        } elseif (preg_match('/[^\x20-\x7E]/', $domain)) {
            throw ValidationException::withMessages([
                'domain' => 'Для кириллических доменов необходимо включить PHP-расширение intl.',
            ]);
        }

        return $domain;
    }
}
