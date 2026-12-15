<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Account overview for signed-in customers. Guests are sent to Fortify's
 * login page by the `auth` middleware and returned here after signing in.
 */
class AccountController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('account.show', [
            'user' => $request->user(),
            'bagCount' => (int) collect($request->session()->get(CartController::SESSION_KEY, []))->sum('quantity'),
        ]);
    }
}
