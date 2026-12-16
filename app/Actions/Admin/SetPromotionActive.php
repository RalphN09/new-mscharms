<?php

namespace App\Actions\Admin;

use App\Enums\PromotionTrigger;
use App\Models\Promotion;
use App\Support\Promotions\WelcomeOffer;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SetPromotionActive
{
    public function __construct(private WelcomeOffer $welcomeOffer) {}

    /**
     * Pause or resume a promotion. Only one welcome offer may be switched on at a time.
     *
     * @throws ValidationException
     */
    public function handle(Promotion $promotion, bool $active): Promotion
    {
        Gate::authorize('admin');

        if ($active && $promotion->trigger === PromotionTrigger::Welcome && ($running = $this->welcomeOffer->switchedOnOtherThan($promotion))) {
            throw ValidationException::withMessages([
                'page' => "Only one welcome offer can be switched on at a time. Pause “{$running->name}” first.",
            ]);
        }

        $promotion->update(['is_active' => $active]);

        return $promotion;
    }
}
