<?php

namespace App\Actions\Admin;

use App\Actions\Admin\Concerns\GeneratesSlugs;
use App\Models\Category;
use App\Support\ImageUploader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Create a category (pass null) or update one. New categories go last; the slug is only set on create.
 */
class SaveCategory
{
    use GeneratesSlugs;

    public function __construct(private ImageUploader $uploader) {}

    public function handle(?Category $category, string $name, ?string $description, ?UploadedFile $photo): Category
    {
        Gate::authorize('admin');

        $category ??= new Category([
            'slug' => $this->uniqueSlug(Category::class, $name),
            'position' => (int) Category::query()->max('position') + 1,
        ]);

        $previousImage = $category->image;
        $newImage = $photo ? $this->uploader->store($photo, 'categories') : null;

        DB::transaction(fn () => $category->fill([
            'name' => $name,
            'description' => $description,
            'image' => $newImage ?? $previousImage,
        ])->save());

        if ($newImage !== null) {
            $this->uploader->delete($previousImage);
        }

        return $category;
    }
}
