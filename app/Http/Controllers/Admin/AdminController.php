<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Base for every admin controller. Applies the `admin` Gate to all of its actions wherever
 * the controller is routed, so an admin page stays protected even if a route is ever
 * registered outside the `/admin` group. Form requests and App\Actions\Admin\* check again.
 */
abstract class AdminController extends Controller implements HasMiddleware
{
    /**
     * @return list<Middleware>
     */
    public static function middleware(): array
    {
        return [new Middleware('can:admin')];
    }
}
