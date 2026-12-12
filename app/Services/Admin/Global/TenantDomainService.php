<?php

namespace App\Services\Admin\Global;

use App\Models\Tenant\Tenant;
use App\Models\Tenant\TenantDomain;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TenantDomainService
{
    public function list(array $filters = [])
    {
        return TenantDomain::query()
            ->with(['tenant:id,name,slug'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where('domain', 'like', "%{$search}%")
                    ->orWhereHas('tenant', function ($tenantQuery) use ($search) {
                        $tenantQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('slug', 'like', "%{$search}%");
                    });
            })
            ->orderByDesc('is_primary')
            ->orderBy('domain')
            ->paginate(min(max((int) ($filters['per_page'] ?? 25), 1), 100));
    }

    public function create(Tenant $tenant, array $data): TenantDomain
    {
        $domain = $this->normalizeDomain($data['domain']);

        if (TenantDomain::where('domain', $domain)->exists()) {
            throw ValidationException::withMessages([
                'domain' => 'Этот домен уже привязан к тенанту.',
            ]);
        }

        return DB::transaction(function () use ($tenant, $data, $domain) {
            $makePrimary = (bool) ($data['is_primary'] ?? false)
                || !$tenant->domains()->exists();

            if ($makePrimary) {
                $tenant->domains()->update(['is_primary' => false]);
            }

            return $tenant->domains()->create([
                'domain' => $domain,
                'is_primary' => $makePrimary,
                'is_active' => $data['is_active'] ?? true,
            ]);
        });
    }

    public function update(TenantDomain $domain, array $data): TenantDomain
    {
        return DB::transaction(function () use ($domain, $data) {
            if (array_key_exists('domain', $data)) {
                $normalized = $this->normalizeDomain($data['domain']);
                $exists = TenantDomain::where('domain', $normalized)
                    ->where('id', '!=', $domain->id)
                    ->exists();

                if ($exists) {
                    throw ValidationException::withMessages([
                        'domain' => 'Этот домен уже используется.',
                    ]);
                }

                $data['domain'] = $normalized;
            }

            if (!empty($data['is_primary'])) {
                TenantDomain::where('tenant_id', $domain->tenant_id)
                    ->where('id', '!=', $domain->id)
                    ->update(['is_primary' => false]);
            }

            $domain->update($data);

            // Если основной домен отключили, автоматически выбираем активный.
            if ($domain->is_primary && !$domain->is_active) {
                $domain->update(['is_primary' => false]);
                $replacement = TenantDomain::where('tenant_id', $domain->tenant_id)
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->first();
                $replacement?->update(['is_primary' => true]);
            }

            return $domain->fresh('tenant');
        });
    }

    public function setPrimary(TenantDomain $domain): TenantDomain
    {
        abort_unless($domain->is_active, 422, 'Нельзя назначить основным отключённый домен.');

        return DB::transaction(function () use ($domain) {
            TenantDomain::where('tenant_id', $domain->tenant_id)
                ->update(['is_primary' => false]);

            $domain->update(['is_primary' => true]);

            return $domain->fresh('tenant');
        });
    }

    public function delete(TenantDomain $domain): void
    {
        DB::transaction(function () use ($domain) {
            $wasPrimary = $domain->is_primary;
            $tenantId = $domain->tenant_id;
            $domain->delete();

            if ($wasPrimary) {
                $replacement = TenantDomain::where('tenant_id', $tenantId)
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->first();
                $replacement?->update(['is_primary' => true]);
            }
        });
    }

    public function normalizeDomain(string $value): string
    {
        $domain = trim(mb_strtolower($value));
        $domain = rtrim($domain, '.');

        // Принимаем только hostname, без схемы, порта, пути и wildcard.
        if ($domain === '' || str_contains($domain, '://') || str_contains($domain, '/') || str_contains($domain, ':') || str_contains($domain, '*')) {
            throw ValidationException::withMessages([
                'domain' => 'Укажите домен без https://, www добавляется отдельной записью, без порта и пути.',
            ]);
        }

        if (function_exists('idn_to_ascii')) {
            $ascii = idn_to_ascii($domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            if ($ascii === false) {
                throw ValidationException::withMessages(['domain' => 'Не удалось преобразовать домен в Punycode.']);
            }
            $domain = strtolower($ascii);
        }

        if (strlen($domain) > 253 || !preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/i', $domain)) {
            throw ValidationException::withMessages(['domain' => 'Укажите корректное доменное имя, например example.ru.']);
        }

        return $domain;
    }
}
