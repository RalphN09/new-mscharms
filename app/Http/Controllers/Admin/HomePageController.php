<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\ResetHomePage;
use App\Actions\Admin\SaveHomePage;
use App\Http\Requests\Admin\HomePageRequest;
use App\Support\HomePage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The home page editor: pictures, words and buttons of every section, which sections show,
 * and their order.
 */
class HomePageController extends AdminController
{
    public function edit(HomePage $homePage): View
    {
        return view('admin.home.edit', ['sections' => $homePage->all()]);
    }

    public function update(HomePageRequest $request, SaveHomePage $saveHomePage): RedirectResponse
    {
        $saveHomePage->handle($request->order(), $request->content(), $request->newPhotos(), $request->removedPhotos());

        return to_route('admin.home.edit')->with('status', 'The home page was saved. Shoppers see the changes right away.');
    }

    public function reset(ResetHomePage $resetHomePage): RedirectResponse
    {
        Gate::authorize('admin');

        $resetHomePage->handle();

        return to_route('admin.home.edit')->with('status', 'The home page is back to its original pictures and words.');
    }
}
