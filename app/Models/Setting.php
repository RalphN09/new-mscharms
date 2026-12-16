<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A store-wide value the admin edits, stored as text under a key. Read through a typed
 * wrapper such as App\Support\GiftWrapping rather than directly.
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    public static function valueOf(string $key, ?string $default = null): ?string
    {
        return static::query()->where('key', $key)->value('value') ?? $default;
    }

    public static function put(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
