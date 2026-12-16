<?php

namespace App\Actions\Admin;

use App\Support\HomePage;
use App\Support\ImageUploader;
use Illuminate\Support\Facades\Gate;

/**
 * Put the home page back as designed, deleting the pictures uploaded for it.
 */
class ResetHomePage
{
    public function __construct(private HomePage $homePage, private ImageUploader $uploader) {}

    public function handle(): void
    {
        Gate::authorize('admin');

        $photos = $this->homePage->photos();

        $this->homePage->reset();

        array_map($this->uploader->delete(...), $photos);
    }
}
