<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Stores admin photo uploads on the public disk as WebP, turned upright and scaled down
 * so phone photos stay light. Uses GD (no extra dependency).
 *
 * Stored values look like "uploads/products/01JF….webp"; <x-storefront.image> tells them
 * apart from Unsplash photo IDs by that prefix.
 */
class ImageUploader
{
    public const PREFIX = 'uploads/';

    public const MAX_DIMENSION = 2000;

    /**
     * Validation rules for an uploaded photo, shared by the admin form requests.
     *
     * @return list<string>
     */
    public static function rules(): array
    {
        return ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'];
    }

    public static function isUpload(?string $value): bool
    {
        return $value !== null && str_starts_with($value, self::PREFIX);
    }

    /**
     * @param  string  $folder  e.g. "products" or "categories"
     * @return string the stored path, relative to the public disk
     */
    public function store(UploadedFile $file, string $folder): string
    {
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if (! $image instanceof GdImage) {
            throw new RuntimeException('This picture could not be read.');
        }

        $image = $this->scaled($this->upright($image, $file), self::MAX_DIMENSION);

        ob_start();
        imagewebp($image, null, 82);
        $bytes = (string) ob_get_clean();

        $path = self::PREFIX.$folder.'/'.Str::lower((string) Str::ulid()).'.webp';
        Storage::disk('public')->put($path, $bytes);

        return $path;
    }

    /**
     * Remove a stored upload. Unsplash IDs and unknown values are ignored.
     */
    public function delete(?string $path): void
    {
        if (self::isUpload($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Phone cameras save JPEGs sideways and record the turn in EXIF; apply it.
     */
    private function upright(GdImage $image, UploadedFile $file): GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array($file->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1);

        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle === 0 ? $image : (imagerotate($image, $angle, 0) ?: $image);
    }

    private function scaled(GdImage $image, int $maxDimension): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $longest = max($width, $height);

        if ($longest <= $maxDimension) {
            return $image;
        }

        $ratio = $maxDimension / $longest;

        return imagescale($image, (int) round($width * $ratio), (int) round($height * $ratio)) ?: $image;
    }
}
