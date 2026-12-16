<?php

namespace App\Models;

use App\Enums\Governorate;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The delivery fee and promise for one governorate, edited in the admin. One row per
 * governorate, created by its migration (so there is no factory: tests update those rows).
 * Amounts are in cents.
 */
#[Fillable(['governorate', 'fee', 'free_over', 'estimate', 'is_active'])]
class DeliveryZone extends Model
{
    /**
     * Governorates the store delivers to.
     *
     * @param  Builder<DeliveryZone>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * The fee for an order whose total after discount is $orderAmount: free from `free_over`.
     */
    public function feeFor(int $orderAmount): int
    {
        return $this->free_over !== null && $orderAmount >= $this->free_over ? 0 : $this->fee;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'governorate' => Governorate::class,
            'fee' => 'integer',
            'free_over' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
