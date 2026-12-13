<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Tenant;
use App\Models\Tenant\TenantTapLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Inertia\Inertia;

class TenantTapLinkController extends Controller
{
    /**
     * Помощник для получения текущего тенанта
     */
    /**
     * Получение текущего тенанта.
     */
    /**
     * Получение текущего тенанта.
     */
    private function getCurrentTenant($request)
    {
        // 1. Из Request attributes (TenantResolver)
        $tenant = $request->attributes->get('tenant');


        if ($tenant instanceof \App\Models\Tenant\Tenant) {
            return $tenant;
        }

        // 2. Из контейнера Laravel
        if (app()->bound('tenant')) {
            $tenant = app('tenant');


            if ($tenant instanceof \App\Models\Tenant\Tenant) {
                return $tenant;
            }
        }

        // 3. Из параметра маршрута
        $routeTenant = $request->route('tenant');

        if ($routeTenant instanceof \App\Models\Tenant\Tenant) {
            return $routeTenant;
        }

        if (is_string($routeTenant) && $routeTenant !== '') {
            $tenant = \App\Models\Tenant\Tenant::where('slug', $routeTenant)->first();

            if ($tenant) {
                return $tenant;
            }
        }

        // 4. Последний резерв — авторизованный пользователь
        $user = Auth::guard('tenant')->user();

        if ($user && $user->tenant) {
            return $user->tenant;
        }

        abort(404, 'Тенант не определён');
    }

    /**
     * 🌐 ФРОНТЕНД: Получение данных для публичной страницы Taplink
     */
    /**
     * ФРОНТЕНД: Получение данных для публичной страницы TapLink.
     */
    public function landing(Request $request, $slug)
    {

        $tenant = Tenant::where('slug', $slug)
            ->with(['tapLinks' => function ($query) {
                $query
                    ->where('is_active', true)
                    ->orderBy('sort_order', 'asc');
            }])
            ->firstOrFail();


        // Получаем meta.
        $meta = $tenant->meta ?? [];


        if (is_string($meta)) {
            $meta = json_decode($meta, true) ?? [];
        }

        // Получаем конфигурацию TapLink.
        $config = is_array($meta)
            ? ($meta['taplink'] ?? [])
            : [];

        if (!is_array($config)) {
            $config = [];
        }

        // Поддерживаем старый формат:
        // { config: { profile: ..., style: ..., blocks: ... } }
        if (
            !isset($config['profile']) &&
            isset($config['config']) &&
            is_array($config['config'])
        ) {
            $config = $config['config'];
        } elseif (isset($config['config'])) {
            // Удаляем исторический дубликат.
            unset($config['config']);
        }


        $user = Auth::guard('tenant')->user();

        if ($user) {
            $user->loadMissing('tenant');
        }


        Inertia::setRootView('mobile');



        return Inertia::render('TapLinkLanding', [
            'tenant' => $tenant,
            'tenant_user' => $user,
            'taplink' => $config,
            'tap_links' => $tenant->tapLinks,
        ]);
    }

    /**
     * Получение конфигурации TapLink.
     */
    public function getConfig(Request $request)
    {
        $tenant = $this->getCurrentTenant($request);

        $meta = $tenant->meta ?? [];

        if (is_string($meta)) {
            $meta = json_decode($meta, true) ?? [];
        }

        $config = is_array($meta)
            ? ($meta['taplink'] ?? [])
            : [];

        if (!is_array($config)) {
            $config = [];
        }

        // Удаляем устаревший вложенный дубликат.
        if (
            isset($config['config']) &&
            is_array($config['config']) &&
            (
                isset($config['profile']) ||
                isset($config['style']) ||
                isset($config['blocks']) ||
                isset($config['buttons'])
            )
        ) {
            unset($config['config']);
        }

        return response()->json([
            'config' => $config,
        ]);
    }


    /**
     * Общая логика сохранения конфигурации TapLink.
     */
    private function persistTaplinkConfig(Request $request)
    {
        $tenant = $this->getCurrentTenant($request);

        $payload = $request->all();



        unset($payload['_token']);

        // Поддерживаем два формата:
        // 1. { profile: ..., style: ..., blocks: ... }
        // 2. { config: { profile: ..., style: ..., blocks: ... } }

        if (
            !array_key_exists('profile', $payload) &&
            isset($payload['config']) &&
            is_array($payload['config'])
        ) {
            $payload = $payload['config'];
        } elseif (
            isset($payload['profile']) &&
            isset($payload['config']) &&
            is_array($payload['config'])
        ) {
            // Удаляем устаревший вложенный дубликат config.
            unset($payload['config']);
        }

        if (empty($payload)) {
            return response()->json([
                'success' => false,
                'message' => 'Конфигурация TapLink не передана',
            ], 422);
        }

        // Проверяем структуру конфигурации.
        $validated = \Illuminate\Support\Facades\Validator::make(
            $payload,
            [
                'profile' => 'sometimes|array',
                'profile.logo' => 'nullable|string|max:1000',
                'profile.title' => 'nullable|string|max:255',
                'profile.subtitle' => 'nullable|string|max:500',
                'profile.description' => 'nullable|string|max:3000',

                'buttons' => 'sometimes|array',
                'blocks' => 'sometimes|array',

                'contacts' => 'sometimes|array',
                'style' => 'sometimes|array',

                'quickButtonMode' => 'sometimes|in:combined,template',
                'published' => 'sometimes|boolean',
                'mode' => 'sometimes|string|max:50',
            ]
        )->validate();



        // Получаем существующие meta.
        $meta = $tenant->meta ?? [];

        if (is_string($meta)) {
            $meta = json_decode($meta, true) ?? [];
        }

        if (!is_array($meta)) {
            $meta = [];
        }

        // Получаем предыдущую конфигурацию TapLink.
        $current = $meta['taplink'] ?? [];

        if (!is_array($current)) {
            $current = [];
        }



        // Убираем старый вложенный дубликат из ранее сохранённых данных.
        if (
            isset($current['config']) &&
            is_array($current['config']) &&
            (
                isset($current['profile']) ||
                isset($current['style']) ||
                isset($current['blocks']) ||
                isset($current['buttons'])
            )
        ) {
            unset($current['config']);
        }

        // Обновляем основные поля.
        $next = array_replace($current, $validated);

        // Объектные разделы объединяем, чтобы частичное обновление
        // не стирало остальные параметры.
        foreach (['profile', 'contacts', 'style'] as $section) {
            if (
                isset($validated[$section]) &&
                is_array($validated[$section])
            ) {
                $next[$section] = array_replace(
                    $current[$section] ?? [],
                    $validated[$section]
                );
            }
        }



        // Массивы кнопок и блоков заменяем полностью.
        // Это важно: удалённые пользователем элементы не должны возвращаться.
        foreach (['buttons', 'blocks'] as $section) {
            if (array_key_exists($section, $validated)) {
                $next[$section] = $validated[$section];
            }
        }

        // Сохраняем только TapLink, не затрагивая seo и другие meta.
        $meta['taplink'] = $next;



        $tenant->meta = $meta;


        $tenant->save();



        return response()->json([
            'success' => true,
            'message' => 'Настройки TapLink успешно сохранены',

            // Оба ключа оставлены для совместимости со старым Vue Store.
            'config' => $next,
            'taplink' => $next,
        ]);
    }

    /**
     * Первоначальное сохранение конфигурации.
     * POST /taplink/config
     */
    public function saveConfig(Request $request)
    {

        return $this->persistTaplinkConfig($request);
    }

    /**
     * Обновление конфигурации.
     * PUT /taplink/config
     */
    public function updateConfig(Request $request)
    {
        return $this->persistTaplinkConfig($request);
    }



    /**
     * ⚙️ АДМИНКА: Получение списка ссылок для Vue-компонента
     */
    public function adminIndex()
    {
        $tenant = $this->getCurrentTenant();

        $links = TenantTapLink::where('tenant_id', $tenant->id)
            ->orderBy('sort_order', 'asc')
            ->get();

        return response()->json($links);
    }

    /**
     * ⚙️ АДМИНКА: Создание новой ссылки
     */
    public function store(Request $request)
    {
        $tenant = $this->getCurrentTenant();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'url' => 'required|url|max:255',
            'icon' => 'nullable|string|max:100',
            'icon_bg' => 'nullable|string|max:20',
        ]);

        // Определяем максимальный sort_order, чтобы новая ссылка добавлялась в конец
        $maxSort = TenantTapLink::where('tenant_id', $tenant->id)->max('sort_order') ?? 0;

        $link = TenantTapLink::create([
            'tenant_id' => $tenant->id,
            'title' => $validated['title'],
            'url' => $validated['url'],
            'icon' => $validated['icon'] ?? 'fa-solid fa-link',
            'icon_bg' => $validated['icon_bg'] ?? '#6366f1',
            'sort_order' => $maxSort + 1,
            'is_active' => true,
        ]);

        return response()->json($link, 201);
    }

    /**
     * ⚙️ АДМИНКА: Обновление ссылки
     */
    public function update(Request $request, TenantTapLink $taplink)
    {
        $tenant = $this->getCurrentTenant();

        // 🔒 БЕЗОПАСНОСТЬ: Проверяем, что ссылка принадлежит текущему тенанту
        if ($taplink->tenant_id !== $tenant->id) {
            abort(403, 'Доступ запрещен');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'url' => 'required|url|max:255',
            'icon' => 'nullable|string|max:100',
            'icon_bg' => 'nullable|string|max:20',
            'is_active' => 'boolean',
        ]);

        $taplink->update($validated);

        return response()->json($taplink);
    }

    /**
     * ⚙️ АДМИНКА: Удаление ссылки
     */
    public function destroy(TenantTapLink $taplink)
    {
        $tenant = $this->getCurrentTenant();

        // 🔒 БЕЗОПАСНОСТЬ: Проверяем, что ссылка принадлежит текущему тенанту
        if ($taplink->tenant_id !== $tenant->id) {
            abort(403, 'Доступ запрещен');
        }

        $taplink->delete();

        return response()->json(['message' => 'Ссылка успешно удалена']);
    }

    /**
     * ⚙️ АДМИНКА: Перемещение ссылки вверх или вниз (для кнопок в Vue)
     */
    public function move(Request $request, TenantTapLink $taplink)
    {
        $tenant = $this->getCurrentTenant();

        if ($taplink->tenant_id !== $tenant->id) {
            abort(403, 'Доступ запрещен');
        }

        $validated = $request->validate([
            'direction' => 'required|in:up,down'
        ]);

        $query = TenantTapLink::where('tenant_id', $tenant->id);

        // Находим соседнюю ссылку в зависимости от направления
        if ($validated['direction'] === 'up') {
            $targetLink = $query->where('sort_order', '<', $taplink->sort_order)
                ->orderBy('sort_order', 'desc')
                ->first();
        } else {
            $targetLink = $query->where('sort_order', '>', $taplink->sort_order)
                ->orderBy('sort_order', 'asc')
                ->first();
        }

        // Если соседняя ссылка найдена, меняем их sort_order местами
        if ($targetLink) {
            $currentSort = $taplink->sort_order;
            $targetSort = $targetLink->sort_order;

            $taplink->sort_order = $targetSort;
            $targetLink->sort_order = $currentSort;

            $taplink->save();
            $targetLink->save();
        }

        // Возвращаем обновленный отсортированный список для мгновенного обновления во Vue
        $updatedLinks = TenantTapLink::where('tenant_id', $tenant->id)
            ->orderBy('sort_order', 'asc')
            ->get();

        return response()->json($updatedLinks);
    }
}
