<?php

namespace App\Http\Controllers\Admin\Global;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Global\StoreTenantRequest;
use App\Http\Requests\Admin\Global\UpdateTenantRequest;
use App\Http\Requests\Admin\Global\UpdateTenantBalanceRequest;
use App\Http\Resources\Admin\TenantResource;
use App\Models\Tenant\Tenant;
use App\Services\Admin\Global\TenantManagementService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TenantController extends Controller
{
    protected TenantManagementService $tenantService;

    public function __construct(TenantManagementService $tenantService)
    {
        $this->tenantService = $tenantService;
    }

    /**
     * Список тенантов с фильтрацией и пагинацией
     */
    public function index(Request $request)
    {


        $filters = $request->only(['search', 'is_active', 'plan_slug', 'sort_by', 'sort_dir']);
        $perPage = $request->input('per_page', 15);

        $tenants = $this->tenantService->getTenants($filters, $perPage);

        return TenantResource::collection($tenants);
    }

    /**
     * Создание нового тенанта
     */
    public function store(StoreTenantRequest $request)
    {


        $tenant = $this->tenantService->createTenant($request->validated());

        return (new TenantResource($tenant))
            ->response()
            ->setStatusCode(201);
    }


    public function personalDataConsent(Request $request) {
        Inertia::setRootView('mobile');

        return Inertia::render('PersonalDataConsent');
    }

    public function privacy(Request $request){
        Inertia::setRootView('mobile');

        return Inertia::render('PrivacyPolicy');
    }

    public function payment(Request $request) {
        Inertia::setRootView('mobile');

        return Inertia::render('PaymentPage');
    }
    public function create(Request $request)
    {
        Inertia::setRootView('mobile');

        return Inertia::render('CalculatorPage', [
            'businessTypes' => [
                [
                    'value' => 'restaurant',
                    'label' => 'Ресторан / кафе',
                    'description' => 'Меню, заказы, доставка, бронирование столов',
                    'icon' => 'utensils',
                ],
                [
                    'value' => 'shop',
                    'label' => 'Магазин',
                    'description' => 'Каталог, корзина, заказы и доставка',
                    'icon' => 'shopping-bag',
                ],
                [
                    'value' => 'barbershop',
                    'label' => 'Барбершоп',
                    'description' => 'Услуги, запись, мастера и клиенты',
                    'icon' => 'scissors',
                ],
                [
                    'value' => 'beauty',
                    'label' => 'Салон красоты',
                    'description' => 'Услуги, расписание, мастера и запись',
                    'icon' => 'sparkles',
                ],
                [
                    'value' => 'medicine',
                    'label' => 'Медицина',
                    'description' => 'Услуги, специалисты и запись на приём',
                    'icon' => 'heart-pulse',
                ],
                [
                    'value' => 'fitness',
                    'label' => 'Фитнес',
                    'description' => 'Абонементы, занятия и расписание',
                    'icon' => 'dumbbell',
                ],
                [
                    'value' => 'other',
                    'label' => 'Другой бизнес',
                    'description' => 'Соберём приложение под ваши задачи',
                    'icon' => 'layout-grid',
                ],
            ],
        ]);
    }

    /**
     * Просмотр конкретного тенанта
     */
    public function show(Request $request, Tenant $tenant)
    {

        // Загружаем дополнительную статистику, если запрошено
        if ($request->boolean('with_stats')) {
            $stats = $this->tenantService->getTenantStats($tenant);
            $tenant->users_count = $stats['users_count'];
            $tenant->active_users_count = $stats['active_users_count'];
            $tenant->orders_count = $stats['orders_count'];
        }

        return new TenantResource($tenant);
    }

    /**
     * Обновление тенанта
     */
    public function update(UpdateTenantRequest $request, Tenant $tenant)
    {

        $tenant = $this->tenantService->updateTenant($tenant, $request->validated());

        return new TenantResource($tenant);
    }

    /**
     * Удаление тенанта
     */
    public function destroy(Tenant $tenant)
    {


        $this->tenantService->deleteTenant($tenant);

        return response()->json([
            'success' => true,
            'message' => 'Тенант успешно удален',
        ]);
    }

    /**
     * Переключение статуса активности тенанта
     */
    public function toggleStatus(Tenant $tenant)
    {


        $tenant = $this->tenantService->toggleStatus($tenant);

        return new TenantResource($tenant);
    }

    /**
     * Изменение баланса тенанта
     */
    public function updateBalance(UpdateTenantBalanceRequest $request, Tenant $tenant)
    {


        $amount = $request->input('amount');
        $reason = $request->input('reason', '');

        $tenant = $this->tenantService->updateBalance($tenant, $amount, $reason);

        return new TenantResource($tenant);
    }
}
