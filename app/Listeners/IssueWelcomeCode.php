<?php

namespace App\Listeners;

use App\Models\User;
use App\Support\Promotions\WelcomeOffer;
use Illuminate\Auth\Events\Login;

/**
 * On sign-in (registration signs the new account in too), issue the welcome code
 * once and flash it so the storefront pop-up can greet the shopper with it.
 */
class IssueWelcomeCode
{
    /**
     * Session flash key read by <x-storefront.promo-popup>.
     */
    public const FLASH_KEY = 'welcome_code';

    public function __construct(private WelcomeOffer $welcomeOffer) {}

    public function handle(Login $event): void
    {
        if (! $event->user instanceof User || $event->user->isAdmin()) {
            return;
        }

        $code = $this->welcomeOffer->issueTo($event->user);

        if ($code !== null) {
            session()->flash(self::FLASH_KEY, $code->code);
        }
    }
}
