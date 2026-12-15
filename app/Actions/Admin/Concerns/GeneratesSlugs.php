<?php

namespace App\Actions\Admin\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait GeneratesSlugs
{
    /**
     * A URL slug from the name, made unique with "-2", "-3"… Slugs are only set on
     * create so public links never break when something is renamed.
     *
     * @param  class-string<Model>  $model
     */
    protected function uniqueSlug(string $model, string $name): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base;

        for ($suffix = 2; $model::query()->where('slug', $slug)->exists(); $suffix++) {
            $slug = "{$base}-{$suffix}";
        }

        return $slug;
    }
}
