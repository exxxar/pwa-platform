<?php

namespace App\Services\Agent;

use App\Models\Agent\Agent;
use App\Models\Agent\AgentClient;
use App\Models\Tenant\Tenant;
use App\Models\Tenant\TenantPermission;
use App\Models\Tenant\TenantRole;
use App\Models\Tenant\TenantUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AgentTenantService
{
    /**
     * Получить приложения агента с фильтрами.
     */
    public function getAgentTenants(
        Agent $agent,
        array $filters = []
    ): \Illuminate\Database\Eloquent\Collection {
        $query = Tenant::where('agent_id', $agent->id);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('client_name', 'like', "%{$search}%");
            });
        }

        return $query->orderByDesc('created_at')->get();
    }

    /**
     * Привязать приложение к клиенту.
     */
    public function assignClient(Tenant $tenant, AgentClient $client): void
    {
        $tenant->update([
            'agent_id' => $client->agent_id,
            'client_id' => $client->id,
        ]);
    }

    /**
     * Подсчитать доход по приложению.
     */
    public function calculateTenantEarnings(Tenant $tenant): float
    {
        return (float) $tenant->transactions()->sum('amount');
    }

    /**
     * Создать тенанта на основе данных калькулятора.
     */
    public function createFromCalculator(
        ?Agent $agent,
        array $calculatorData
    ): array {
        return DB::transaction(function () use ($agent, $calculatorData) {

            $formData = $calculatorData['formData'] ?? null;

            if (!is_array($formData)) {
                throw new \InvalidArgumentException(
                    'Calculator data must contain a formData array.'
                );
            }

            // Проверяем обязательные данные.
            foreach ([
                         'businessType',
                         'customName',
                         'systemName',
                         'clientName',
                         'clientEmail',
                         'clientPhone',
                     ] as $field) {
                if (empty($formData[$field])) {
                    throw new \InvalidArgumentException(
                        "Missing calculator field: {$field}"
                    );
                }
            }

            // Нормализуем массивы.
            $features = $formData['features'] ?? [];
            $integrations = $formData['integrations'] ?? [];
            $services = $formData['services'] ?? [];

            if (
                !is_array($features) ||
                !is_array($integrations) ||
                !is_array($services)
            ) {
                throw new \InvalidArgumentException(
                    'Calculator features, integrations and services must be arrays.'
                );
            }

            // 1. Название и slug.
            $businessName = $this->getBusinessName(
                $formData['businessType']
            );

            $tenantName = $formData['customName']
                ?: ($businessName . ' App');

            $slug = $formData['systemName'];

            // 2. Базовая конфигурация.
            $baseMeta = [
                'sbp' => [
                    'sber' => [],
                    'tinkoff' => [
                        'tax' => 'osn',
                        'vat' => 'none',
                        // Реквизиты платёжного терминала
                        // следует хранить в серверной конфигурации,
                        // а не в исходном коде.
                    ],
                    'selected_sbp_bank' => 'tinkoff',
                ],

                'icons' => [
                    [
                        'slug' => 'profile',
                        'title' => 'Профиль',
                        'has_icon' => true,
                        'image_url' => 'profile.png',
                        'is_visible' => true,
                    ],
                    [
                        'slug' => 'shop',
                        'title' => 'Заказать Доставку',
                        'has_icon' => true,
                        'image_url' => 'shop.png',
                        'is_visible' => true,
                    ],
                    [
                        'slug' => 'basket',
                        'title' => 'Корзина',
                        'has_icon' => true,
                        'image_url' => 'basket.png',
                        'is_visible' => true,
                    ],
                    [
                        'slug' => 'history',
                        'title' => 'История заказов',
                        'has_icon' => true,
                        'image_url' => 'history.png',
                        'is_visible' => true,
                    ],
                ],

                'manager' => [
                    'link' => 'https://t.me/EgorShipilov',
                    'title' => 'Написать',
                ],

                'min_price' => 800,
                'can_use_sbp' => true,
                'shop_coords' => '45.070734, 39.037108',
                'price_per_km' => 70,
                'min_base_delivery_price' => 100,

                'calculator_quote' => [
                    'total_price' => $calculatorData['total'] ?? 0,
                    'monthly_price' => $calculatorData['monthly'] ?? 0,
                    'features' => $features,
                    'integrations' => $integrations,
                    'services' => $services,
                    'design' => $formData['design'] ?? null,
                    'catalog' => $formData['catalog'] ?? null,
                    'deadline' => $formData['deadline'] ?? null,
                ],

                'payment_plan' => [
                    'plan_id' => $formData['paymentPlan'] ?? 'free',
                    'plan_price' => $calculatorData['planPrice'] ?? 0,
                    'plan_balance' => $calculatorData['planBalance'] ?? 100,
                    'activated_at' => now()->toIso8601String(),
                ],
            ];



            $tenant = Tenant::create([
                'uuid' => (string) Str::uuid(),
                'slug' => $formData['systemName'],
                'name' => $formData['customName'],
                'app_type' => $formData['businessType'] ?? 'shop',
                'meta' => [
                    'calculator' => $formData,
                    'client' => [
                        'name' => $formData['clientName'] ?? null,
                        'phone' => $formData['clientPhone'] ?? null,
                        'email' => $formData['clientEmail'] ?? null,
                    ],
                ],
                'balance' => $calculatorData['planBalance'] ?? 0,
                'plan_slug' => $formData['paymentPlan'] ?? 'free',
                'is_active' => true,
            ]);

            // 4. Создаём права, роль и администратора.
            $adminCredentials = $this->provisionTenant(
                $tenant,
                $formData
            );

            if ($agent) {
                $agent->increment('tenant_count');
            }

            return [
                'tenant' => $tenant,
                'admin' => $adminCredentials,
            ];
        });
    }

    /**
     * Название бизнеса.
     */
    private function getBusinessName(string $type): string
    {
        $map = [
            'coffee' => 'Кофейня',
            'shop' => 'Магазин',
            'beauty' => 'Салон красоты',
            'fitness' => 'Фитнес-клуб',
            'hotel' => 'Отель',
            'auto' => 'Автосервис',
            'delivery' => 'Доставка',
            'other' => 'Бизнес',
        ];

        return $map[$type] ?? 'Приложение';
    }

    /**
     * Настройка прав, ролей и администратора.
     */
    private function provisionTenant(
        Tenant $tenant,
        array $formData
    ): array {

        // 1. Создаём разрешения.
        $permissionsMap = config('permissions.map', []);

        $permissionIds = [];

        foreach ($permissionsMap as $name => $label) {
            $permission = TenantPermission::firstOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'name' => $name,
                ],
                [
                    'label' => $label,
                ]
            );

            $permissionIds[] = $permission->id;
        }

        // 2. Создаём роль суперадминистратора.
        $role = TenantRole::firstOrCreate(
            [
                'tenant_id' => $tenant->id,
                'name' => 'super_admin',
            ],
            [
                'label' => 'Суперадмин',
            ]
        );

        // 3. Назначаем разрешения напрямую через pivot-таблицу.
        // Важно: tenant_id указывается явно для каждой записи.
        if (!empty($permissionIds)) {

            $pivotRows = [];

            foreach ($permissionIds as $permissionId) {
                $pivotRows[] = [
                    'tenant_id' => $tenant->id,
                    'tenant_permission_id' => $permissionId,
                    'tenant_role_id' => $role->id,
                ];
            }

            DB::table('tenant_permission_role')->insertOrIgnore(
                $pivotRows
            );
        }

        // 4. Данные администратора.
        $adminName = trim($formData['clientName']);
        $adminEmail = mb_strtolower(trim($formData['clientEmail']));
        $adminPhone = trim($formData['clientPhone']);

        $passwordMode = $formData['adminPasswordMode'] ?? 'default';

        if ($passwordMode === 'custom') {
            $plainPassword = $formData['adminPassword'];
        } else {
            $plainPassword = Str::random(24);
        }

        // 5. Ищем пользователя в рамках текущего тенанта.
        $adminUser = TenantUser::where('tenant_id', $tenant->id)
            ->where('email', $adminEmail)
            ->first();

        if (!$adminUser) {
            $adminUser = TenantUser::create([
                'tenant_id' => $tenant->id,
                'uuid' => (string) Str::uuid(),
                'name' => $adminName,
                'email' => $adminEmail,
                'phone' => $adminPhone,
                'password' => Hash::make($plainPassword),
                'is_active' => true,
                'is_vip' => true,
                'referral_code' => Str::upper(Str::random(8)),
            ]);
        }

        // 6. Назначаем роль пользователю.
        $adminUser->roles()->syncWithoutDetaching([
            $role->id => [
                'tenant_id' => $tenant->id,
            ],
        ]);

        return [
            'user_id' => $adminUser->id,
            'email' => $adminUser->email,
            'name' => $adminUser->name,

            'temporary_password' => $adminUser->wasRecentlyCreated
                ? $plainPassword
                : null,
        ];
    }
}
