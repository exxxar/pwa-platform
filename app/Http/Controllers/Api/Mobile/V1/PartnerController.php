<?php

namespace App\Http\Controllers\Api\Mobile\V1;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Partner;
use Illuminate\Http\Request;

class PartnerController extends Controller
{
    /**
     * Active partners belonging to the app's fixed (parent) tenant.
     */
    public function index(Request $request)
    {
        $partners = Partner::query()
            ->where('tenant_id', app('tenant')->id)
            ->active()
            ->ordered()
            ->get();

        return response()->json([
            'data' => $partners->map(fn (Partner $partner) => $this->serializePartner($partner))->values(),
        ]);
    }

    /**
     * Show one partner, but only if it belongs to the configured parent tenant.
     */
    public function show(Request $request, int $id)
    {
        $partner = Partner::query()
            ->where('tenant_id', app('tenant')->id)
            ->active()
            ->whereKey($id)
            ->firstOrFail();

        return response()->json([
            'data' => $this->serializePartner($partner),
        ]);
    }

    private function serializePartner(Partner $partner): array
    {
        return [
            'id' => $partner->id,
            'tenant_partner_id' => $partner->tenant_partner_id,
            'title' => $partner->title,
            'description' => $partner->description,
            'tags' => $partner->tags ?? [],
            'order_position' => $partner->order_position,
            'image' => $partner->image,
            'extra_charge' => $partner->extra_charge,
            'address' => $partner->address,
            'shop_coords' => $partner->shop_coords,
            'partner_slug' => $partner->partner_slug,
            'is_active' => (bool) $partner->is_active,
        ];
    }
}
