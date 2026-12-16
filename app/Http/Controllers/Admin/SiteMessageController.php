<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\SaveSiteMessage;
use App\Http\Requests\Admin\SiteMessageRequest;
use App\Support\AnnouncementBar;
use App\Support\SiteMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The strip above the storefront header and the pop-up message shown when the site opens.
 */
class SiteMessageController extends AdminController
{
    public function edit(AnnouncementBar $announcementBar, SiteMessage $siteMessage): View
    {
        return view('admin.site-message.edit', [
            'bar' => $announcementBar->all(),
            'popup' => $siteMessage->all(),
        ]);
    }

    public function update(SiteMessageRequest $request, SaveSiteMessage $saveSiteMessage): RedirectResponse
    {
        $saveSiteMessage->handle(
            $request->bar(),
            $request->popup(),
            $request->file('popup_image'),
            $request->boolean('remove_popup_image'),
        );

        return to_route('admin.site-message.edit')->with('status', 'The banner and pop-up were saved. Shoppers see them right away.');
    }
}
