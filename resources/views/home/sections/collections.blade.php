{{--
    Collections (categories): swipe row on mobile and tablet, four columns from lg.
    $section comes from App\Support\HomePage; right under the brand statement ($previous)
    the statement's bottom padding already separates them, so the top padding is dropped.
--}}
@use('App\Rules\SafeLink')

<section @class(['pb-12 md:pb-16 lg:pb-20' => $previous === 'statement', 'section-y' => $previous !== 'statement']) aria-labelledby="collections-title">
    <div class="container-page flex flex-col gap-10">
        <x-storefront.section-heading
            id="collections-title"
            :eyebrow="$section['eyebrow']"
            :title="$section['title']"
            :link="$section['link_label'] ? ['label' => $section['link_label'], 'url' => SafeLink::href($section['link_url'])] : null"
        />

        <ul class="no-scrollbar -mx-4 flex snap-x snap-mandatory scroll-px-4 gap-4 overflow-x-auto px-4 md:-mx-6 md:scroll-px-6 md:px-6 lg:mx-0 lg:grid lg:grid-cols-4 lg:gap-6 lg:overflow-visible lg:px-0">
            @foreach ($categories as $category)
                <li class="w-[78%] shrink-0 snap-start sm:w-[45%] md:w-[38%] lg:w-auto">
                    <a href="{{ route('categories.show', $category) }}" class="group relative block aspect-portrait overflow-hidden bg-surface">
                        <x-storefront.image
                            :photo="$category->image"
                            :alt="$category->name"
                            sizes="(min-width: 1024px) 25vw, (min-width: 768px) 38vw, (min-width: 640px) 45vw, 78vw"
                            :widths="[400, 700, 1000]"
                            class="size-full transition-transform duration-700 group-hover:scale-105"
                        />
                        <div class="absolute inset-0 bg-linear-to-t from-ink/75 via-ink/10 to-ink/0"></div>
                        <div class="absolute inset-x-0 bottom-0 flex flex-col gap-2 p-6 text-white">
                            <p class="eyebrow text-white/75">{{ $category->products_count }} {{ Str::plural('piece', $category->products_count) }}</p>
                            <h3 class="font-display text-4xl font-medium text-white">{{ $category->name }}</h3>
                            @if ($category->description)
                                <p class="text-sm text-white/80">{{ $category->description }}</p>
                            @endif
                            <span class="mt-2 inline-flex items-center gap-2 text-sm font-medium">
                                Shop {{ Str::lower($category->name) }}
                                <x-icon name="arrow-right" class="size-4 transition-transform group-hover:translate-x-1" />
                            </span>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</section>
