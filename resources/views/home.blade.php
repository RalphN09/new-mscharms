<x-layouts.storefront>
    {{-- Hero: full-bleed editorial image --}}
    <section class="relative isolate overflow-hidden bg-ink" aria-labelledby="hero-title">
        <x-storefront.image
            photo="1762505464529-1a37df13674f"
            alt="Hands wearing stacked diamond rings against dark fur"
            sizes="100vw"
            :widths="[640, 960, 1440, 1920, 2560]"
            loading="eager"
            fetchpriority="high"
            class="absolute inset-0 -z-10 size-full"
        />
        <div class="absolute inset-0 -z-10 bg-linear-to-t from-ink/85 via-ink/35 to-ink/0 md:bg-linear-to-r md:from-ink/80 md:via-ink/35 md:to-ink/0"></div>

        <div class="container-page flex h-[calc(100svh-6.5rem)] max-h-[54rem] min-h-[32rem] items-end pb-14 md:items-center md:pb-0 lg:h-[calc(100svh-10.5rem)]">
            <div class="flex max-w-xl flex-col gap-5 text-white">
                <p class="eyebrow text-accent-bright">The Winter Edit</p>
                <h1 id="hero-title" class="display-title text-white">Light, held in gold</h1>
                <p class="max-w-md text-base text-white/80 md:text-lg">
                    Diamonds set by hand in solid 18k gold. New pieces made to be layered, gifted and worn every day.
                </p>
                <div class="flex flex-wrap items-center gap-x-8 gap-y-4 pt-2">
                    <a href="{{ route('collections') }}" class="btn btn-inverse btn-lg">Discover the collection</a>
                    <a href="#new-arrivals" class="link-underline text-sm font-medium text-white">Shop new arrivals</a>
                </div>
            </div>
        </div>
    </section>

    {{-- Brand statement --}}
    <section class="section-y">
        <div class="container-narrow flex flex-col items-center gap-6 text-center">
            <p class="eyebrow text-accent">The House</p>
            <p class="font-display text-h2 leading-snug font-medium text-balance">
                Jewelry with a quiet confidence: considered proportions, honest materials and a finish you can feel.
            </p>
            <a href="#" class="link-underline text-sm font-medium">Our story</a>
        </div>
    </section>

    {{-- Collections (categories): swipe row on mobile and tablet, four columns from lg --}}
    <section class="pb-12 md:pb-16 lg:pb-20" aria-labelledby="collections-title">
        <div class="container-page flex flex-col gap-10">
            <x-storefront.section-heading
                id="collections-title"
                eyebrow="Shop by category"
                title="Our collections"
                :link="['label' => 'View all collections', 'url' => route('collections')]"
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

    {{-- Editorial picture: full-bleed, 4:3 on mobile, banner from md --}}
    <figure class="aspect-[4/3] bg-cream md:aspect-banner">
        <x-storefront.image
            photo="1631982690223-8aa4be0a2497"
            alt="Three gold rings resting in a cream jewelry box"
            sizes="100vw"
            :widths="[640, 1024, 1600, 2400]"
            class="size-full"
        />
    </figure>

    {{-- New arrivals --}}
    <section id="new-arrivals" class="section-y scroll-mt-32" aria-labelledby="new-arrivals-title">
        <div class="container-page flex flex-col gap-10">
            <x-storefront.section-heading
                id="new-arrivals-title"
                eyebrow="Just in"
                title="New arrivals"
                intro="Fresh from the atelier: pieces to start a stack or finish a look."
                :link="['label' => 'Shop all new in', 'url' => route('new-arrivals')]"
            />

            <div class="product-grid md:grid-cols-2 lg:grid-cols-4">
                @foreach ($products as $product)
                    <x-storefront.product-card :product="$product" />
                @endforeach
            </div>
        </div>
    </section>

    {{-- Gifting: full-bleed image with overlaid card --}}
    <section class="relative pb-12 md:pb-0" aria-labelledby="gifting-title">
        <div class="aspect-[4/3] md:aspect-banner">
            <x-storefront.image
                photo="1585960622850-ed33c41d6418"
                alt="Woman in a white shirt wearing a fine gold necklace"
                sizes="100vw"
                :widths="[640, 1024, 1600, 2400]"
                class="size-full object-[center_30%]"
            />
        </div>

        <div class="md:absolute md:inset-0 md:flex md:items-center">
            <div class="container-page">
                <div class="relative -mt-12 flex flex-col gap-5 bg-canvas p-8 shadow-card md:mt-0 md:max-w-md md:p-10">
                    <p class="eyebrow text-accent">Gifting</p>
                    <h2 id="gifting-title" class="font-display text-h2 font-medium">Gifts they will keep forever</h2>
                    <p class="text-muted">
                        Every order arrives in our signature box with a handwritten note. Not sure? Exchanges are free for 60 days.
                    </p>
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('gifts') }}" class="btn btn-primary">Shop gifts</a>
                        <a href="{{ route('gifts', ['price' => 'under-1000']) }}" class="btn btn-secondary">Gifts under $1,000</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Newsletter (not wired to a backend yet) --}}
    <section class="section-y bg-cream" aria-labelledby="newsletter-title">
        <div class="container-narrow flex flex-col items-center gap-5 text-center">
            <p class="eyebrow text-accent">The Letter</p>
            <h2 id="newsletter-title" class="font-display text-h2 font-medium">First access, quietly delivered</h2>
            <p class="max-w-md text-muted">
                New collections, private previews and styling notes. One email a month, never more.
            </p>
            <form action="#" class="mt-2 flex w-full max-w-md flex-col gap-4 sm:flex-row sm:items-end" onsubmit="return false">
                <label for="newsletter-email" class="sr-only">Email address</label>
                <input id="newsletter-email" type="email" name="email" required placeholder="Your email address" autocomplete="email" class="field-underline">
                <button type="submit" class="btn btn-primary shrink-0">Subscribe</button>
            </form>
        </div>
    </section>
</x-layouts.storefront>
