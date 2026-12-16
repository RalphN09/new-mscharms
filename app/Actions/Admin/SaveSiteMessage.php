<?php

namespace App\Actions\Admin;

use App\Support\AnnouncementBar;
use App\Support\ImageUploader;
use App\Support\SiteMessage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Save the announcement bar and the site pop-up message (with its optional picture).
 */
class SaveSiteMessage
{
    public function __construct(
        private AnnouncementBar $announcementBar,
        private SiteMessage $siteMessage,
        private ImageUploader $uploader,
    ) {}

    /**
     * @param  array{enabled: bool, text: ?string, link_label: ?string, link_url: ?string}  $bar
     * @param  array<string, mixed>  $popup  SiteMessage fields except image and version
     */
    public function handle(array $bar, array $popup, ?UploadedFile $image = null, bool $removeImage = false): void
    {
        Gate::authorize('admin');

        $previousImage = $this->siteMessage->all()['image'];
        $newImage = $image ? $this->uploader->store($image, 'site') : null;
        $keptImage = $removeImage ? null : $previousImage;

        DB::transaction(function () use ($bar, $popup, $newImage, $keptImage): void {
            $this->announcementBar->update($bar);
            $this->siteMessage->update([...$popup, 'image' => $newImage ?? $keptImage]);
        });

        if ($newImage !== null || $removeImage) {
            $this->uploader->delete($previousImage);
        }
    }
}
