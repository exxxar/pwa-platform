<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Tenant;
use App\Models\Tenant\TenantTapLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class TenantTapLinkController extends Controller
{
    private function currentTenant(): ?Tenant
    {
        $user = Auth::guard('tenant')->user();

        if ($user?->tenant) {
            return $user->tenant;
        }

        return app()->bound('tenant') ? app('tenant') : null;
    }

    private function editorTenant(): Tenant
    {
        $tenant = $this->currentTenant();

        abort_unless($tenant, 404, 'Тенант не определён');

        return $tenant;
    }

    private function defaultConfig(Tenant $tenant): array
    {
        return [
            'profile' => [
                'logo' => $tenant->icon,
                'title' => $tenant->name ?? '',
                'subtitle' => $tenant->short_name ?? '',
                'description' => $tenant->description ?? '',
            ],
            'buttons' => [],
            'blocks' => [],
            'contacts' => [
                'phone' => '',
                'email' => '',
                'address' => '',
                'telegram' => '',
                'vk' => '',
                'instagram' => '',
                'socials' => [],
            ],
            'style' => [
                'theme' => 'light',
                'background' => '#f4f6f8',
                'surface' => '#ffffff',
                'textColor' => '#172033',
                'mutedColor' => '#687386',
                'accentColor' => '#6257e8',
                'buttonStyle' => 'rounded',
                'buttonLayout' => 'grid',
                'backgroundImage' => null,
            ],
            'published' => true,
        ];
    }

    /**
     * Публичная страница Taplink.
     * GET /taplink/{slug?}
     */
    public function landing(Request $request, ?string $slug = null)
    {
        $tenant = $request->attributes->get('tenant')
            ?? ($request->tenant ?? null)
            ?? (app()->bound('tenant') ? app('tenant') : null);

        if (!$tenant && $slug) {
            $tenant = Tenant::where('slug', $slug)->firstOrFail();
        }

        abort_unless($tenant, 404, 'Тенант не найден');

        $config = data_get($tenant->meta, 'taplink', []);
        $config = array_replace_recursive(
            $this->defaultConfig($tenant),
            is_array($config) ? $config : []
        );

        $user = Auth::guard('tenant')->user();

        // Выбранный режим отображения
        $mode = data_get($config, 'mode', 'taplink');

        // Режим магазина
        if ($mode === 'shop') {
            Inertia::setRootView('shop-lading');

            return Inertia::render('ShopLanding', [
                'tenant' => $tenant,
                'tenant_user' => $user,
                'initial_data' => [],
            ]);
        }

        // Режим TapLink
        $links = $tenant->tapLinks()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        Inertia::setRootView('taplink');

        return Inertia::render('TapLinkLanding', [
            'tenant' => $tenant,
            'tenant_user' => $user,
            'taplink' => $config,
            'tap_links' => $links,
        ]);
    }

    /**
     * Публичная регистрация просмотра или перехода.
     * POST /taplink/track
     */
    public function trackEvent(Request $request)
    {
        $tenant = $request->attributes->get('tenant')
            ?? ($request->tenant ?? null)
            ?? (app()->bound('tenant') ? app('tenant') : null);

        if (!$tenant && $request->filled('tenant_slug')) {
            $tenant = Tenant::where('slug', $request->string('tenant_slug'))->first();
        }

        abort_unless($tenant, 404, 'Тенант не найден');

        $data = $request->validate([
            'event' => 'required|in:page_view,click',
            'link_key' => 'nullable|string|max:120',
            'label' => 'nullable|string|max:255',
            'destination' => 'nullable|string|max:1000',
            'source' => 'nullable|string|max:120',
        ]);

        $ip = (string) $request->ip();
        $ua = (string) $request->userAgent();
        $visitorHash = hash_hmac('sha256', $ip . '|' . $ua, (string) config('app.key'));
        $referrerHost = null;
        if ($request->headers->has('referer')) {
            $referrerHost = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST) ?: null;
        }
        $device = preg_match('/tablet|ipad/i', $ua) ? 'tablet'
            : (preg_match('/mobile|android|iphone/i', $ua) ? 'mobile' : 'desktop');

        DB::table('tenant_taplink_events')->insert([
            'tenant_id' => $tenant->id,
            'event' => $data['event'],
            'link_key' => $data['link_key'] ?? null,
            'label' => $data['label'] ?? null,
            'destination' => $data['destination'] ?? null,
            'source' => $data['source'] ?? ($referrerHost ?: 'direct'),
            'referrer_host' => $referrerHost,
            'visitor_hash' => $visitorHash,
            'device' => $device,
            'created_at' => now(),
        ]);

        return response()->json(['success' => true], 202);
    }

    /**
     * Список ссылок для редактора.
     * GET /tap-links
     */
    public function adminIndex()
    {
        $tenant = $this->editorTenant();

        return response()->json(
            $tenant->tapLinks()->orderBy('sort_order')->get()
        );
    }

    /**
     * Получение конфигурации Taplink.
     * GET /tap-links/config
     */
    public function config()
    {
        $tenant = $this->editorTenant();

        $config = data_get($tenant->meta, 'taplink', []);

        return response()->json(
            array_replace_recursive(
                $this->defaultConfig($tenant),
                is_array($config) ? $config : []
            )
        );
    }

    /**
     * Алиас для маршрута GET /tap-links/config.
     * Оставлен для совместимости с маршрутизацией редактора.
     */
    public function getConfig()
    {
        return $this->config();
    }

    /**
     * Сохранение конфигурации Taplink.
     * PUT /tap-links/config
     */
    public function updateConfig(Request $request)
    {
        $tenant = $this->editorTenant();

        $validated = $request->validate([
            'profile' => 'sometimes|array',
            'profile.logo' => 'nullable|string|max:1000',
            'profile.title' => 'nullable|string|max:255',
            'profile.subtitle' => 'nullable|string|max:500',
            'profile.description' => 'nullable|string|max:3000',

            'buttons' => 'sometimes|array',
            'blocks' => 'sometimes|array',
            'contacts' => 'sometimes|array',
            'style' => 'sometimes|array',
            'published' => 'sometimes|boolean',
        ]);

        $meta = $tenant->meta ?? [];
        $current = data_get($meta, 'taplink', []);

        $base = array_replace_recursive(
            $this->defaultConfig($tenant),
            is_array($current) ? $current : []
        );

        $next = array_replace($base, $validated);

        foreach (['profile', 'contacts', 'style'] as $section) {
            if (isset($validated[$section]) && is_array($validated[$section])) {
                $next[$section] = array_replace(
                    $base[$section] ?? [],
                    $validated[$section]
                );
            }
        }

        // Кнопки и блоки заменяются целиком, чтобы удалённые элементы
        // не восстанавливались из предыдущей конфигурации.
        foreach (['buttons', 'blocks'] as $section) {
            if (array_key_exists($section, $validated)) {
                $next[$section] = $validated[$section];
            }
        }

        $meta['taplink'] = $next;

        $tenant->update(['meta' => $meta]);

        return response()->json([
            'success' => true,
            'taplink' => $meta['taplink'],
        ]);
    }

    /**
     * Алиас для маршрута PUT /tap-links/config.
     */
    public function saveConfig(Request $request)
    {
        return $this->updateConfig($request);
    }

    /**
     * Загрузка изображения или логотипа.
     * POST /tap-links/media
     */
    public function uploadMedia(Request $request)
    {
        $this->editorTenant();

        $validated = $request->validate([
            'file' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $path = $validated['file']->store('taplink', 'public');

        return response()->json([
            'success' => true,
            'url' => Storage::disk('public')->url($path),
            'path' => $path,
        ]);
    }

    /**
     * Создание ссылки.
     * POST /tap-links
     */
    public function store(Request $request)
    {
        $tenant = $this->editorTenant();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'url' => 'required|url|max:255',
            'icon' => 'nullable|string|max:100',
            'icon_bg' => 'nullable|string|max:20',
        ]);

        $maxSort = $tenant->tapLinks()->max('sort_order') ?? 0;

        $link = $tenant->tapLinks()->create($validated + [
                'icon' => $validated['icon'] ?? 'fa-solid fa-link',
                'icon_bg' => $validated['icon_bg'] ?? '#6257e8',
                'sort_order' => $maxSort + 1,
                'is_active' => true,
            ]);

        return response()->json($link, 201);
    }

    /**
     * Обновление ссылки.
     * PUT /tap-links/{taplink}
     */
    public function update(Request $request, TenantTapLink $taplink)
    {
        $tenant = $this->editorTenant();

        abort_unless(
            (int) $taplink->tenant_id === (int) $tenant->id,
            403,
            'Доступ запрещён'
        );

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'url' => 'required|url|max:255',
            'icon' => 'nullable|string|max:100',
            'icon_bg' => 'nullable|string|max:20',
            'is_active' => 'sometimes|boolean',
        ]);

        $taplink->update($validated);

        return response()->json($taplink->fresh());
    }

    /**
     * Удаление ссылки.
     * DELETE /tap-links/{taplink}
     */
    public function destroy(TenantTapLink $taplink)
    {
        $tenant = $this->editorTenant();

        abort_unless(
            (int) $taplink->tenant_id === (int) $tenant->id,
            403,
            'Доступ запрещён'
        );

        $taplink->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Перемещение ссылки вверх или вниз.
     * POST /tap-links/{taplink}/move
     */
    public function move(Request $request, TenantTapLink $taplink)
    {
        $tenant = $this->editorTenant();

        abort_unless(
            (int) $taplink->tenant_id === (int) $tenant->id,
            403,
            'Доступ запрещён'
        );

        $direction = $request->validate([
            'direction' => 'required|in:up,down',
        ])['direction'];

        $query = $tenant->tapLinks();

        $target = $direction === 'up'
            ? $query->where('sort_order', '<', $taplink->sort_order)
                ->orderByDesc('sort_order')
                ->first()
            : $query->where('sort_order', '>', $taplink->sort_order)
                ->orderBy('sort_order')
                ->first();

        if ($target) {
            $currentSort = $taplink->sort_order;
            $taplink->sort_order = $target->sort_order;
            $target->sort_order = $currentSort;

            $taplink->save();
            $target->save();
        }

        return response()->json(
            $tenant->tapLinks()->orderBy('sort_order')->get()
        );
    }

    /**
     * Сводка аналитики Taplink.
     * GET /tap-links/analytics?days=30
     */
    public function analytics(Request $request)
    {
        $tenant = $this->editorTenant();
        $days = (int) $request->query('days', 30);
        $days = in_array($days, [7, 30, 90], true) ? $days : 30;
        $from = now()->subDays($days - 1)->startOfDay();
        $base = DB::table('tenant_taplink_events')
            ->where('tenant_id', $tenant->id)
            ->where('created_at', '>=', $from);

        $views = (clone $base)->where('event', 'page_view')->count();
        $visitors = (clone $base)->where('event', 'page_view')->distinct('visitor_hash')->count('visitor_hash');
        $clicks = (clone $base)->where('event', 'click')->count();
        $clickVisitors = (clone $base)->where('event', 'click')->distinct('visitor_hash')->count('visitor_hash');
        $ctr = $visitors > 0 ? round(($clickVisitors / $visitors) * 100, 1) : 0;

        $topLinks = (clone $base)->where('event', 'click')
            ->select('link_key', 'label', 'destination', DB::raw('COUNT(*) as clicks'), DB::raw('COUNT(DISTINCT visitor_hash) as unique_clickers'))
            ->groupBy('link_key', 'label', 'destination')
            ->orderByDesc('clicks')->limit(20)->get();

        $dailyRows = (clone $base)
            ->selectRaw('DATE(created_at) as day, SUM(CASE WHEN event = ? THEN 1 ELSE 0 END) as views, SUM(CASE WHEN event = ? THEN 1 ELSE 0 END) as clicks', ['page_view', 'click'])
            ->groupByRaw('DATE(created_at)')->orderByRaw('DATE(created_at)')->get();

        $sources = (clone $base)->where('event', 'page_view')
            ->select('source', DB::raw('COUNT(*) as visits'))
            ->groupBy('source')->orderByDesc('visits')->limit(10)->get();
        $devices = (clone $base)->where('event', 'page_view')
            ->select('device', DB::raw('COUNT(*) as visits'))
            ->groupBy('device')->orderByDesc('visits')->get();

        return response()->json([
            'period' => $days,
            'summary' => ['views' => $views, 'visitors' => $visitors, 'clicks' => $clicks, 'click_visitors' => $clickVisitors, 'ctr' => $ctr],
            'daily' => $dailyRows,
            'top_links' => $topLinks,
            'sources' => $sources,
            'devices' => $devices,
        ]);
    }


}
