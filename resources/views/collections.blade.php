@php
    /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\Category> $categories */
@endphp

<x-layouts.storefront
    title="Collections"
    description="Shop every category of fine jewelry: rings, necklaces, earrings and bracelets in gold, diamonds and pearls."
>
    <div class="container-page pt-4 pb-14 lg:pt-6 lg:pb-20">
        <nav aria-label="Breadcrumb" class="mb-8 lg:mb-12">
            <ol class="breadcrumb">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li aria-current="page" class="text-ink">Collections</li>
            </ol>
        </nav>

        <header class="mb-10 flex flex-col items-center gap-3 text-center lg:mb-14">
            <p class="eyebrow text-accent">Shop by category</p>
            <h1 class="display-title">Collections</h1>
            <p class="max-w-xl text-muted">
                Every piece in the boutique, by category. Find the ring, necklace, earrings or bracelet you have been looking for.
            </p>
        </header>

        @if ($categories->isNotEmpty())
            <section aria-labelledby="collections-grid-title">
                <h2 id="collections-grid-title" class="sr-only">All categories</h2>

                <ul class="grid grid-cols-2 gap-x-4 gap-y-10 md:gap-x-6 lg:grid-cols-4">
                    @foreach ($categories as $category)
                        <li>
                            <a href="{{ route('categories.show', $category) }}" class="group flex flex-col gap-4">
                                <div class="aspect-portrait overflow-hidden bg-surface">
                                    <x-storefront.image
                                        :photo="$category->image"
                                        :alt="$category->name"
                                        sizes="(min-width: 1024px) 25vw, 50vw"
                                        :widths="[300, 600, 900]"
                                        :loading="$loop->index < 2 ? 'eager' : 'lazy'"
                                        class="size-full transition-transform duration-700 group-hover:scale-105"
                                    />
                                </div>

                                <div class="flex flex-col gap-2">
                                    <p class="eyebrow text-muted">{{ $category->products_count }} {{ Str::plural('piece', $category->products_count) }}</p>
                                    <h3 class="font-display text-2xl font-medium transition-colors group-hover:text-accent md:text-3xl">{{ $category->name }}</h3>
                                    @if ($category->description)
                                        <p class="text-sm text-muted">{{ $category->description }}</p>
                                    @endif
                                    <span class="mt-1 inline-flex items-center gap-2 text-sm font-medium">
                                        Shop {{ Str::lower($category->name) }}
                                        <x-icon name="arrow-right" class="size-4 transition-transform group-hover:translate-x-1" />
                                    </span>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @else
            <div class="flex flex-col items-center gap-5 border-y border-line py-16 text-center">
                <h2 class="font-display text-h2 font-medium">Our collections are on their way</h2>
                <p class="max-w-md text-muted">There is nothing to browse just yet. In the meantime, see what has just arrived.</p>
                <a href="{{ route('new-arrivals') }}" class="btn btn-primary">Shop new arrivals</a>
            </div>
        @endif
    </div>
</x-layouts.storefront>
