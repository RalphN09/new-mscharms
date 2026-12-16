<?php

namespace App\Actions\Admin;

use App\Support\HomePage;
use App\Support\ImageUploader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Throwable;

/**
 * Save the home page: words, links, which sections show, their order, and new pictures.
 * A replaced or removed upload is deleted from disk once the new content is saved.
 */
class SaveHomePage
{
    public function __construct(private HomePage $homePage, private ImageUploader $uploader) {}

    /**
     * @param  list<string>  $order  section keys after the hero
     * @param  array<string, array<string, mixed>>  $content  words, links and `visible` per section
     * @param  array<string, array<string, UploadedFile>>  $newPhotos  section → field → picture
     * @param  list<string>  $removedPhotos  optional pictures to drop, as "<section>.<field>"
     */
    public function handle(array $order, array $content, array $newPhotos = [], array $removedPhotos = []): void
    {
        Gate::authorize('admin');

        $current = collect($this->homePage->all())->keyBy('key');
        $stored = [];
        $replaced = [];

        foreach (HomePage::SECTIONS as $key => $section) {
            foreach ($section['fields'] as $name => $field) {
                if ($field['type'] !== 'photo') {
                    continue;
                }

                $previous = $current[$key][$name];
                $photo = $previous;

                if (isset($newPhotos[$key][$name])) {
                    $photo = $stored[] = $this->uploader->store($newPhotos[$key][$name], 'home');
                } elseif (in_array("{$key}.{$name}", $removedPhotos, true)) {
                    $photo = null;
                }

                if ($photo !== $previous) {
                    $replaced[] = $previous;
                }

                $content[$key][$name] = $photo;
            }
        }

        try {
            $this->homePage->update($order, $content);
        } catch (Throwable $exception) {
            array_map($this->uploader->delete(...), $stored);

            throw $exception;
        }

        array_map($this->uploader->delete(...), $replaced);
    }
}
