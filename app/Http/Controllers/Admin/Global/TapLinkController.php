<?php

namespace App\Http\Controllers\Admin\Global;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Tenant;
use App\Models\Tenant\TenantTapLink;
use App\Services\Admin\Global\TapLinkService;
use Illuminate\Http\Request;

class TapLinkController extends Controller
{
    protected TapLinkService $tapLinkService;

    public function __construct(TapLinkService $tapLinkService)
    {
        $this->tapLinkService = $tapLinkService;
    }

    /**
     * Получить список ссылок тенанта.
     */
    public function index(Tenant $tenant)
    {
        return response()->json(
            $this->tapLinkService->getLinks($tenant)
        );
    }

    /**
     * Получить конфигурацию Taplink.
     */
    public function config(Tenant $tenant)
    {
        return response()->json(
            $this->tapLinkService->getConfig($tenant)
        );
    }

    /**
     * Сохранить конфигурацию Taplink.
     */
    public function updateConfig(Request $request, Tenant $tenant)
    {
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

        $config = $this->tapLinkService->updateConfig(
            $tenant,
            $validated
        );

        return response()->json([
            'success' => true,
            'taplink' => $config,
        ]);
    }

    /**
     * Загрузка изображения или логотипа.
     */
    public function uploadMedia(Request $request, Tenant $tenant)
    {
        $validated = $request->validate([
            'file' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $result = $this->tapLinkService->uploadMedia(
            $validated['file']
        );

        return response()->json([
            'success' => true,
            'url' => $result['url'],
            'path' => $result['path'],
        ]);
    }

    /**
     * Создать ссылку.
     */
    public function store(Request $request, Tenant $tenant)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'url' => 'required|url|max:255',
            'icon' => 'nullable|string|max:100',
            'icon_bg' => 'nullable|string|max:20',
            'is_active' => 'sometimes|boolean',
        ]);

        $link = $this->tapLinkService->createLink(
            $tenant,
            $validated
        );

        return response()->json($link, 201);
    }

    /**
     * Обновить ссылку.
     */
    public function update(
        Request $request,
        Tenant $tenant,
        TenantTapLink $taplink
    ) {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'url' => 'required|url|max:255',
            'icon' => 'nullable|string|max:100',
            'icon_bg' => 'nullable|string|max:20',
            'is_active' => 'sometimes|boolean',
        ]);

        $link = $this->tapLinkService->updateLink(
            $tenant,
            $taplink,
            $validated
        );

        return response()->json($link);
    }

    /**
     * Удалить ссылку.
     */
    public function destroy(
        Tenant $tenant,
        TenantTapLink $taplink
    ) {
        $this->tapLinkService->deleteLink(
            $tenant,
            $taplink
        );

        return response()->json([
            'success' => true,
            'message' => 'Ссылка успешно удалена',
        ]);
    }

    /**
     * Переместить ссылку.
     */
    public function move(
        Request $request,
        Tenant $tenant,
        TenantTapLink $taplink
    ) {
        $validated = $request->validate([
            'direction' => 'required|in:up,down',
        ]);

        $links = $this->tapLinkService->moveLink(
            $tenant,
            $taplink,
            $validated['direction']
        );

        return response()->json($links);
    }

    /**
     * Получить аналитику Taplink.
     */
    public function analytics(Request $request, Tenant $tenant)
    {
        $days = (int) $request->query('days', 30);

        return response()->json(
            $this->tapLinkService->getAnalytics($tenant, $days)
        );
    }
}
