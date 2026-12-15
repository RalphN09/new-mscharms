@php
    /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\Category> $categories */
    $last = $categories->count() - 1;
@endphp

<x-layouts.admin title="Categories">
    <x-admin.page-header title="Categories" intro="The groups shoppers browse, such as Rings or Earrings. Their order here is the order in the shop menu and on the homepage.">
        <a href="{{ route('admin.categories.create') }}" class="btn btn-primary">
            <x-icon name="plus" />
            Add a category
        </a>
    </x-admin.page-header>

    @if ($categories->isEmpty())
        <div class="flex flex-col items-center gap-4 border border-line bg-canvas px-6 py-14 text-center">
            <x-icon name="grid" class="size-8 text-accent" />
            <h2 class="font-display text-h3 font-medium">No categories yet</h2>
            <p class="text-sm text-muted">Add a category before adding products.</p>
        </div>
    @else
        <div class="border border-line bg-canvas">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Order</th>
                        <th scope="col">Category</th>
                        <th scope="col">Pieces</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categories as $index => $category)
                        <tr>
                            <td data-label="Order">
                                <div class="flex gap-1">
                                    @foreach (['up' => 'Move up', 'down' => 'Move down'] as $direction => $label)
                                        <form method="POST" action="{{ route('admin.categories.move', $category) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="direction" value="{{ $direction }}">
                                            <button
                                                type="submit"
                                                class="btn btn-outline btn-sm px-2"
                                                aria-label="{{ $label }}: {{ $category->name }}"
                                                @disabled(($direction === 'up' && $index === 0) || ($direction === 'down' && $index === $last))
                                            >
                                                <x-icon :name="$direction === 'up' ? 'chevron-up' : 'chevron-down'" class="size-4" />
                                            </button>
                                        </form>
                                    @endforeach
                                </div>
                            </td>
                            <td data-primary>
                                <a href="{{ route('admin.categories.edit', $category) }}" class="flex items-center gap-3 font-medium hover:text-accent">
                                    <span class="block size-12 shrink-0 overflow-hidden bg-surface">
                                        @if ($category->image)
                                            <x-storefront.image :photo="$category->image" alt="" :widths="[120]" sizes="48px" class="size-full" />
                                        @endif
                                    </span>
                                    {{ $category->name }}
                                </a>
                            </td>
                            <td data-label="Pieces" class="tabular-nums">{{ $category->products_count }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-outline btn-sm">Edit</a>
                                    @if ($category->products_count === 0)
                                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Delete the category “{{ $category->name }}”? This cannot be undone.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline btn-sm text-sale">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="text-xs text-muted">A category can only be deleted when it has no pieces. Move its pieces to another category first.</p>
    @endif
</x-layouts.admin>
