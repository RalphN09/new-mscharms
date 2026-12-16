<?php

namespace App\Actions\Admin;

use App\Models\Promotion;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class DeletePromotion
{
    /**
     * Refused once the promotion has been used on an order, so the record of that
     * discount survives (the database restricts it too); pause it instead.
     *
     * @throws ValidationException
     */
    public function handle(Promotion $promotion): void
    {
        Gate::authorize('admin');

        if ($promotion->redemptions()->exists()) {
            throw ValidationException::withMessages([
                'page' => "“{$promotion->name}” has been used on orders, so it is kept for the records. Pause it instead.",
            ]);
        }

        $promotion->delete();
    }
}
