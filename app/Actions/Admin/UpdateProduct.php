<?php

namespace App\Actions\Admin;

use App\Actions\Admin\Concerns\SavesProductPhotos;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateProduct
{
    use SavesProductPhotos;

    /**
     * The slug is kept so the public link never changes. Showing a hidden piece publishes it now;
     * a piece that is already visible keeps its original date (and its "New" badge timing).
     *
     * @param  array<string, mixed>  $attributes  column values, money in cents
     * @param  list<string>  $keptPhotos  current photos to keep, in order
     * @param  list<UploadedFile>  $newPhotos
     */
    public function handle(Product $product, array $attributes, bool $visible, array $keptPhotos, array $newPhotos): Product
    {
        Gate::authorize('admin');

        return $this->withPhotos($product->images, $keptPhotos, $newPhotos, function (array $images) use ($product, $attributes, $visible): Product {
            DB::transaction(fn () => $product->update([
                ...$attributes,
                'images' => $images,
                'published_at' => $visible ? ($product->isPublished() ? $product->published_at : now()) : null,
            ]));

            return $product;
        });
    }
}
