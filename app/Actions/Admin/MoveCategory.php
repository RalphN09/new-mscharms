<?php

namespace App\Actions\Admin;

use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class MoveCategory
{
    /**
     * Swap places with the neighbouring category. Positions are renumbered 1…n first,
     * so gaps or ties from older data never block a move.
     */
    public function handle(Category $category, string $direction): void
    {
        Gate::authorize('admin');

        DB::transaction(function () use ($category, $direction): void {
            $ordered = Category::query()->orderBy('position')->orderBy('id')->lockForUpdate()->get()->values();
            $index = $ordered->search(fn (Category $item): bool => $item->is($category));
            $target = $direction === 'up' ? $index - 1 : $index + 1;

            if ($index === false || ! $ordered->has($target)) {
                return;
            }

            $items = $ordered->all();
            [$items[$index], $items[$target]] = [$items[$target], $items[$index]];

            foreach ($items as $position => $item) {
                if ($item->position !== $position + 1) {
                    $item->update(['position' => $position + 1]);
                }
            }
        });
    }
}
