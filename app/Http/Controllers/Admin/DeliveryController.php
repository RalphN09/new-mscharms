<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\SaveDeliveryZones;
use App\Enums\Governorate;
use App\Http\Requests\Admin\DeliveryZonesRequest;
use App\Models\DeliveryZone;
use App\Support\GiftWrapping;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Delivery fees and promises per governorate, and the gift wrapping offer, as shown and
 * charged in the bag and at checkout.
 */
class DeliveryController extends AdminController
{
    public function index(GiftWrapping $giftWrapping): View
    {
        $zones = DeliveryZone::query()->get()->keyBy(fn (DeliveryZone $zone): string => $zone->governorate->value);

        return view('admin.delivery.index', [
            'zones' => collect(Governorate::cases())
                ->map(fn (Governorate $governorate): DeliveryZone => $zones->get($governorate->value) ?? new DeliveryZone(['governorate' => $governorate, 'is_active' => false])),
            'giftWrapOffered' => $giftWrapping->isOffered(),
            'giftWrapFee' => $giftWrapping->fee(),
        ]);
    }

    public function update(DeliveryZonesRequest $request, SaveDeliveryZones $saveDeliveryZones): RedirectResponse
    {
        $saveDeliveryZones->handle($request->zoneAttributes(), $request->giftWrapOffered(), $request->giftWrapFee());

        return to_route('admin.delivery.index')->with('status', 'Delivery and gift wrapping were saved. The bag and checkout use them right away.');
    }
}
