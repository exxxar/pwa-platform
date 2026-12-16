<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Services\Agent\AgentTenantService;
use App\Services\TurnstileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class AgentTenantController extends Controller
{
    public function __construct(
        private AgentTenantService $tenantService,
        private TurnstileService $turnstileService
    ) {
    }

    /**
     * POST /api/tenants
     * Публичное создание приложения через калькулятор.
     */
    public function store(Request $request): JsonResponse
    {
        // 1. Проверяем, включена ли серверная CAPTCHA.
        $turnstileEnabled = filter_var(
            config('services.turnstile.enabled', false),
            FILTER_VALIDATE_BOOLEAN
        );

        // 2. Правила валидации.
        $rules = [
            // Honeypot
            'website' => [
                'nullable',
                'string',
                'max:0',
            ],

            // Основной объект калькулятора
            'formData' => [
                'required',
                'array',
            ],

            'formData.website' => [
                'nullable',
                'string',
                'max:0',
            ],

            // Основные параметры приложения
            'formData.businessType' => [
                'required',
                'string',
                'max:100',
            ],

            'formData.customName' => [
                'required',
                'string',
                'max:255',
            ],

            'formData.systemName' => [
                'required',
                'string',
                'regex:/^[a-z0-9-]+$/',
                'max:255',
            ],

            // Контакты клиента
            'formData.clientName' => [
                'required',
                'string',
                'max:255',
            ],

            'formData.clientPhone' => [
                'required',
                'string',
                'max:30',
            ],

            'formData.clientEmail' => [
                'required',
                'email',
                'max:255',
            ],

            // Тип приложения и функциональность
            'formData.features' => [
                'present',
                'array',
            ],

            'formData.features.*' => [
                'string',
                'max:100',
            ],

            // Интеграции
            'formData.integrations' => [
                'present',
                'array',
            ],

            'formData.integrations.*' => [
                'string',
                'max:100',
            ],

            // Дизайн
            'formData.design' => [
                'required',
                'string',
                'max:100',
            ],

            // Размер каталога
            'formData.catalog' => [
                'required',
                'string',
                'max:100',
            ],

            // Услуги
            'formData.services' => [
                'present',
                'array',
            ],

            'formData.services.*' => [
                'string',
                'max:100',
            ],

            // Сроки
            'formData.deadline' => [
                'required',
                'string',
                'max:100',
            ],

            // Тариф
            'formData.paymentPlan' => [
                'required',
                'string',
                'in:free,monthly,yearly,custom',
            ],

            'formData.customAmount' => [
                'nullable',
                'numeric',
                'min:500',
            ],

            // Пароль администратора
            'formData.adminPasswordMode' => [
                'required',
                'string',
                'in:default,custom',
            ],

            'formData.adminPassword' => [
                'nullable',
                'required_if:formData.adminPasswordMode,custom',
                'string',
                'min:12',
                'same:formData.adminPassword_confirmation',
            ],

            'formData.adminPassword_confirmation' => [
                'nullable',
                'string',
            ],

            // Дополнительная информация о заполнении
            'formElapsedSeconds' => [
                'nullable',
                'integer',
                'min:0',
                'max:86400',
            ],

            // Расчёт стоимости
            'total' => [
                'required',
                'numeric',
                'min:0',
            ],

            'monthly' => [
                'required',
                'numeric',
                'min:0',
            ],

            'planPrice' => [
                'required',
                'numeric',
                'min:0',
            ],

            'planBalance' => [
                'required',
                'numeric',
                'min:0',
            ],
        ];

        // Turnstile
        $rules['turnstileToken'] = $turnstileEnabled
            ? ['required', 'string']
            : ['nullable', 'string'];

        // 3. Валидируем запрос.
        $validated = $request->validate($rules);

        // 4. Honeypot.
        if (
            !empty($validated['website']) ||
            !empty(data_get($validated, 'formData.website'))
        ) {
            Log::warning('Tenant creation blocked: honeypot triggered', [
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Не удалось обработать запрос. Обновите страницу и попробуйте снова.',
            ], 422);
        }

        // 5. Проверка Turnstile.
        if ($turnstileEnabled) {
            $token = $validated['turnstileToken'] ?? null;

            if (
                !$token ||
                !$this->turnstileService->verify($token, $request->ip())
            ) {
                Log::warning('Tenant creation blocked: Turnstile verification failed', [
                    'ip' => $request->ip(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Проверка безопасности не пройдена.',
                ], 422);
            }
        }

        // 6. Проверяем структуру formData.
        if (
            !isset($validated['formData']) ||
            !is_array($validated['formData'])
        ) {
            Log::error('Invalid calculator payload structure', [
                'keys' => array_keys($validated),
                'formData_type' => gettype($validated['formData'] ?? null),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Не удалось обработать данные формы. Обновите страницу и попробуйте снова.',
            ], 422);
        }

        // 7. Создание тенанта.
        try {
            // Публичный сценарий: агент отсутствует.
            $result = $this->tenantService->createFromCalculator(
                null,
                $validated
            );

            $tenant = $result['tenant'];
            $admin = $result['admin'];

            return response()->json([
                'success' => true,
                'message' => 'Приложение успешно создано и настроено!',
                'data' => [
                    'id' => $tenant->id,
                    'name' => $tenant->name,
                    'slug' => $tenant->slug,
                    'url' => 'https://' . $tenant->slug . '.mypwa.ru',
                    'admin' => $admin,
                ],
            ], 201);

        } catch (Throwable $e) {
            Log::error('Public tenant creation failed', [
                'ip' => $request->ip(),
                'exception' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Не удалось создать приложение. Попробуйте позже.',
            ], 500);
        }
    }
}
