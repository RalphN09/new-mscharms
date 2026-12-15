<?php

namespace App\Actions\Admin;

use App\Actions\Admin\Concerns\GeneratesSlugs;
use App\Actions\Admin\Concerns\SavesProductPhotos;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CreateProduct
{
    use GeneratesSlugs, SavesProductPhotos;

    /**
     * @param  array<string, mixed>  $attributes  column values, money in cents (see ProductRequest::productAttributes())
     * @param  list<UploadedFile>  $photos
     */
    public function handle(array $attributes, bool $visible, array $photos): Product
    {
        Gate::authorize('admin');

        return $this->withPhotos([], [], $photos, fn (array $images): Product => DB::transaction(
            fn (): Product => Product::create([
                ...$attributes,
                'slug' => $this->uniqueSlug(Product::class, $attributes['name']),
                'images' => $images,
                'published_at' => $visible ? now() : null,
            ]),
        ));
    }
}
