<?php

namespace App\Actions\Admin\Concerns;

use App\Support\ImageUploader;
use Illuminate\Http\UploadedFile;
use Throwable;

trait SavesProductPhotos
{
    /**
     * Store the uploads, run the save with the final photo list (kept photos first, in order,
     * then new ones), and clean up files on disk: new uploads if the save fails, removed photos once it succeeds.
     *
     * @template TResult
     *
     * @param  list<string>  $previous  photos before the edit
     * @param  list<string>  $kept  current photos to keep, in order
     * @param  list<UploadedFile>  $uploads
     * @param  callable(list<string>): TResult  $save
     * @return TResult
     */
    protected function withPhotos(array $previous, array $kept, array $uploads, callable $save): mixed
    {
        $uploader = app(ImageUploader::class);
        $stored = [];

        try {
            foreach ($uploads as $upload) {
                $stored[] = $uploader->store($upload, 'products');
            }

            $result = $save([...$kept, ...$stored]);
        } catch (Throwable $exception) {
            array_map($uploader->delete(...), $stored);

            throw $exception;
        }

        array_map($uploader->delete(...), array_values(array_diff($previous, $kept)));

        return $result;
    }
}
