<?php

namespace App\Http\Controllers;

use App\Models\UserPromotionCode;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Account overview for signed-in customers. Guests are sent to Fortify's
 * login page by the `auth` middleware and returned here after signing in.
 */
class AccountController extends Controller
{
    /**
     * Orders listed on the account page, newest first.
     */
    public const RECENT_ORDERS = 10;

    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('account.show', [
            'user' => $user,
            'bagCount' => (int) collect($request->session()->get(CartController::SESSION_KEY, []))->sum('quantity'),
            'orders' => $user->orders()->withCount('items')->latest('placed_at')->limit(self::RECENT_ORDERS)->get(),
            'offers' => $user->promotionCodes()
                ->unredeemed()
                ->with('promotion')
                ->latest()
                ->get()
                ->filter(fn (UserPromotionCode $code): bool => $code->promotion->isLive())
                ->values(),
        ]);
    }
}
