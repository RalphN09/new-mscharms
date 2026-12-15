<?php

namespace App\Actions\Admin;

use App\Models\Category;
use App\Support\ImageUploader;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class DeleteCategory
{
    public function __construct(private ImageUploader $uploader) {}

    /**
     * Refused while the category still has pieces (the database restricts it too).
     *
     * @throws ValidationException
     */
    public function handle(Category $category): void
    {
        Gate::authorize('admin');

        $count = $category->products()->count();

        if ($count > 0) {
            throw ValidationException::withMessages([
                'category' => "“{$category->name}” still has {$count} ".str('piece')->plural($count).'. Move them to another category or change them first.',
            ]);
        }

        $category->delete();
        $this->uploader->delete($category->image);
    }
}
