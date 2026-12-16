<?php

namespace App\Actions\Admin;

use App\Models\DeliveryZone;
use App\Support\GiftWrapping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Save the delivery fee, free-delivery amount, estimate and on/off for every governorate at once,
 * and the gift wrapping offer and price.
 */
class SaveDeliveryZones
{
    public function __construct(private GiftWrapping $giftWrapping) {}

    /**
     * @param  array<string, array{fee: int, free_over: ?int, estimate: ?string, is_active: bool}>  $zones  keyed by governorate
     * @param  int  $giftWrapFee  per wrapped piece, in cents
     */
    public function handle(array $zones, bool $giftWrapOffered, int $giftWrapFee): void
    {
        Gate::authorize('admin');

        DB::transaction(function () use ($zones, $giftWrapOffered, $giftWrapFee): void {
            foreach ($zones as $governorate => $attributes) {
                DeliveryZone::query()->updateOrCreate(['governorate' => $governorate], $attributes);
            }

            $this->giftWrapping->update($giftWrapOffered, $giftWrapFee);
        });
    }
}
