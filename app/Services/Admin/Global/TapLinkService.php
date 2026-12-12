<?php

namespace App\Services\Admin\Global;

use App\Models\Tenant\Tenant;
use App\Models\Tenant\TenantTapLink;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TapLinkService
{
    /**
     * Конфигурация Taplink по умолчанию.
     */
    public function defaultConfig(Tenant $tenant): array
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
     * Получить конфигурацию Taplink тенанта.
     */
    public function getConfig(Tenant $tenant): array
    {
        $config = data_get($tenant->meta, 'taplink', []);

        return array_replace_recursive(
            $this->defaultConfig($tenant),
            is_array($config) ? $config : []
        );
    }

    /**
     * Сохранить конфигурацию Taplink.
     */
    public function updateConfig(Tenant $tenant, array $data): array
    {
        $meta = $tenant->meta ?? [];

        $current = data_get($meta, 'taplink', []);

        $base = array_replace_recursive(
            $this->defaultConfig($tenant),
            is_array($current) ? $current : []
        );

        $next = array_replace($base, $data);

        // Частичное обновление вложенных секций.
        foreach (['profile', 'contacts', 'style'] as $section) {
            if (isset($data[$section]) && is_array($data[$section])) {
                $next[$section] = array_replace(
                    $base[$section] ?? [],
                    $data[$section]
                );
            }
        }

        // Кнопки и блоки заменяются целиком.
        foreach (['buttons', 'blocks'] as $section) {
            if (array_key_exists($section, $data)) {
                $next[$section] = $data[$section];
            }
        }

        $meta['taplink'] = $next;

        $tenant->update([
            'meta' => $meta,
        ]);

        return $meta['taplink'];
    }

    /**
     * Получить список ссылок тенанта.
     */
    public function getLinks(Tenant $tenant)
    {
        return $tenant->tapLinks()
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Создать ссылку.
     */
    public function createLink(Tenant $tenant, array $data): TenantTapLink
    {
        $maxSort = $tenant->tapLinks()->max('sort_order') ?? 0;

        return $tenant->tapLinks()->create([
            'title' => $data['title'],
            'url' => $data['url'],
            'icon' => $data['icon'] ?? 'fa-solid fa-link',
            'icon_bg' => $data['icon_bg'] ?? '#6257e8',
            'sort_order' => $maxSort + 1,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    /**
     * Обновить ссылку.
     */
    public function updateLink(
        Tenant $tenant,
        TenantTapLink $taplink,
        array $data
    ): TenantTapLink {
        $this->checkLinkTenant($tenant, $taplink);

        $taplink->update($data);

        return $taplink->fresh();
    }

    /**
     * Удалить ссылку.
     */
    public function deleteLink(
        Tenant $tenant,
        TenantTapLink $taplink
    ): bool {
        $this->checkLinkTenant($tenant, $taplink);

        return (bool) $taplink->delete();
    }

    /**
     * Переместить ссылку.
     */
    public function moveLink(
        Tenant $tenant,
        TenantTapLink $taplink,
        string $direction
    ) {
        $this->checkLinkTenant($tenant, $taplink);

        return DB::transaction(function () use (
            $tenant,
            $taplink,
            $direction
        ) {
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

                $taplink->update([
                    'sort_order' => $target->sort_order,
                ]);

                $target->update([
                    'sort_order' => $currentSort,
                ]);
            }

            return $this->getLinks($tenant);
        });
    }

    /**
     * Проверка принадлежности ссылки тенанту.
     */
    protected function checkLinkTenant(
        Tenant $tenant,
        TenantTapLink $taplink
    ): void {
        abort_unless(
            (int) $taplink->tenant_id === (int) $tenant->id,
            403,
            'Ссылка не принадлежит указанному тенанту'
        );
    }

    /**
     * Загрузить изображение или логотип.
     */
    public function uploadMedia(UploadedFile $file): array
    {
        $path = $file->store('taplink', 'public');

        return [
            'url' => Storage::disk('public')->url($path),
            'path' => $path,
        ];
    }

    /**
     * Получить аналитику Taplink.
     */
    public function getAnalytics(Tenant $tenant, int $days = 30): array
    {
        $days = in_array($days, [7, 30, 90], true) ? $days : 30;

        $from = now()->subDays($days - 1)->startOfDay();

        $base = DB::table('tenant_taplink_events')
            ->where('tenant_id', $tenant->id)
            ->where('created_at', '>=', $from);

        $views = (clone $base)
            ->where('event', 'page_view')
            ->count();

        $visitors = (clone $base)
            ->where('event', 'page_view')
            ->distinct('visitor_hash')
            ->count('visitor_hash');

        $clicks = (clone $base)
            ->where('event', 'click')
            ->count();

        $clickVisitors = (clone $base)
            ->where('event', 'click')
            ->distinct('visitor_hash')
            ->count('visitor_hash');

        $ctr = $visitors > 0
            ? round(($clickVisitors / $visitors) * 100, 1)
            : 0;

        $topLinks = (clone $base)
            ->where('event', 'click')
            ->select(
                'link_key',
                'label',
                'destination',
                DB::raw('COUNT(*) as clicks'),
                DB::raw('COUNT(DISTINCT visitor_hash) as unique_clickers')
            )
            ->groupBy('link_key', 'label', 'destination')
            ->orderByDesc('clicks')
            ->limit(20)
            ->get();

        $daily = (clone $base)
            ->selectRaw(
                'DATE(created_at) as day,
                SUM(CASE WHEN event = ? THEN 1 ELSE 0 END) as views,
                SUM(CASE WHEN event = ? THEN 1 ELSE 0 END) as clicks',
                ['page_view', 'click']
            )
            ->groupByRaw('DATE(created_at)')
            ->orderByRaw('DATE(created_at)')
            ->get();

        $sources = (clone $base)
            ->where('event', 'page_view')
            ->select('source', DB::raw('COUNT(*) as visits'))
            ->groupBy('source')
            ->orderByDesc('visits')
            ->limit(10)
            ->get();

        $devices = (clone $base)
            ->where('event', 'page_view')
            ->select('device', DB::raw('COUNT(*) as visits'))
            ->groupBy('device')
            ->orderByDesc('visits')
            ->get();

        return [
            'period' => $days,

            'summary' => [
                'views' => $views,
                'visitors' => $visitors,
                'clicks' => $clicks,
                'click_visitors' => $clickVisitors,
                'ctr' => $ctr,
            ],

            'daily' => $daily,
            'top_links' => $topLinks,
            'sources' => $sources,
            'devices' => $devices,
        ];
    }
}
