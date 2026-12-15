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
                    <a href="#" class="btn btn-inverse btn-lg">Discover the collection</a>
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

    {{-- Featured collections: swipe row on mobile, three columns from md --}}
    <section class="pb-12 md:pb-16 lg:pb-20" aria-labelledby="collections-title">
        <div class="container-page flex flex-col gap-10">
            <x-storefront.section-heading
                id="collections-title"
                eyebrow="Collections"
                title="Signature collections"
                :link="['label' => 'View all collections', 'url' => '#']"
            />

            <ul class="no-scrollbar -mx-4 flex snap-x snap-mandatory gap-4 overflow-x-auto px-4 md:mx-0 md:grid md:grid-cols-3 md:gap-6 md:overflow-visible md:px-0">
                @foreach ($collections as $collection)
                    <li class="w-[78%] shrink-0 snap-start sm:w-[60%] md:w-auto">
                        <a href="{{ $collection['url'] }}" class="group relative block aspect-portrait overflow-hidden bg-surface">
                            <x-storefront.image
                                :photo="$collection['image']"
                                :alt="$collection['name'].' collection'"
                                sizes="(min-width: 768px) 33vw, 78vw"
                                :widths="[400, 700, 1000]"
                                class="size-full transition-transform duration-700 group-hover:scale-105"
                            />
                            <div class="absolute inset-0 bg-linear-to-t from-ink/75 via-ink/10 to-ink/0"></div>
                            <div class="absolute inset-x-0 bottom-0 flex flex-col gap-2 p-6 text-white">
                                <p class="eyebrow text-white/75">{{ $collection['pieces'] }} pieces</p>
                                <h3 class="font-display text-4xl font-medium text-white">{{ $collection['name'] }}</h3>
                                <p class="text-sm text-white/80">{{ $collection['tagline'] }}</p>
                                <span class="mt-2 inline-flex items-center gap-2 text-sm font-medium">
                                    Discover
                                    <x-icon name="arrow-right" class="size-4 transition-transform group-hover:translate-x-1" />
                                </span>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Craftsmanship: split editorial --}}
    <section class="bg-cream" aria-labelledby="atelier-title">
        <div class="mx-auto grid max-w-[120rem] lg:grid-cols-2">
            <div class="relative aspect-portrait md:aspect-[3/2] lg:aspect-auto lg:min-h-[40rem]">
                <x-storefront.image
                    photo="1631982690223-8aa4be0a2497"
                    alt="Three gold rings resting in a cream jewelry box"
                    sizes="(min-width: 1024px) 50vw, 100vw"
                    :widths="[600, 900, 1400]"
                    class="absolute inset-0 size-full"
                />
            </div>

            <div class="flex items-center px-4 py-14 md:px-12 lg:px-20 lg:py-24">
                <div class="flex max-w-lg flex-col gap-6">
                    <p class="eyebrow text-accent">The Atelier</p>
                    <h2 id="atelier-title" class="font-display text-h1 font-medium">Made slowly, by hand</h2>
                    <p class="text-muted">
                        Every piece begins as a sketch and is finished at the bench: stones set one by one, edges softened
                        and polished until the gold feels as good as it looks.
                    </p>
                    <ul class="grid grid-cols-3 gap-4 border-y border-line-strong py-6 text-center">
                        <li class="flex flex-col gap-1">
                            <span class="font-display text-3xl font-medium">18k</span>
                            <span class="text-xs tracking-nav text-muted uppercase">Solid gold</span>
                        </li>
                        <li class="flex flex-col gap-1">
                            <span class="font-display text-3xl font-medium">40+</span>
                            <span class="text-xs tracking-nav text-muted uppercase">Hours per piece</span>
                        </li>
                        <li class="flex flex-col gap-1">
                            <span class="font-display text-3xl font-medium">2 yr</span>
                            <span class="text-xs tracking-nav text-muted uppercase">Warranty</span>
                        </li>
                    </ul>
                    <div>
                        <a href="#" class="btn btn-outline">Discover our craft</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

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
    <section class="relative" aria-labelledby="gifting-title">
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
                        <a href="#" class="btn btn-primary">Shop gifts</a>
                        <a href="#" class="btn btn-secondary">Gifts under $1,000</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Shop by category --}}
    <section class="section-y" aria-labelledby="categories-title">
        <div class="container-page flex flex-col gap-10">
            <x-storefront.section-heading id="categories-title" eyebrow="Explore" title="Shop by category" align="center" />

            <ul class="grid grid-cols-2 gap-x-4 gap-y-8 md:gap-x-6 lg:grid-cols-4">
                @foreach ($categories as $category)
                    <li>
                        <a href="{{ route('categories.show', $category) }}" class="group flex flex-col gap-4 text-center">
                            <div class="aspect-product overflow-hidden bg-surface">
                                <x-storefront.image
                                    :photo="$category->image"
                                    :alt="$category->name"
                                    sizes="(min-width: 1024px) 25vw, 50vw"
                                    :widths="[300, 600, 900]"
                                    class="size-full transition-transform duration-700 group-hover:scale-105"
                                />
                            </div>
                            <h3 class="nav-link justify-center text-sm group-hover:text-accent">{{ $category->name }}</h3>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Services --}}
    <section class="border-y border-line" aria-label="Our services">
        <ul class="container-page grid grid-cols-2 gap-x-6 gap-y-10 py-12 lg:grid-cols-4 lg:py-14">
            @foreach ([
                ['icon' => 'truck', 'title' => 'Free insured shipping', 'text' => 'Tracked delivery on every order, worldwide.'],
                ['icon' => 'returns', 'title' => '60-day returns', 'text' => 'Changed your mind? Return or exchange, free.'],
                ['icon' => 'pen', 'title' => 'Complimentary engraving', 'text' => 'Add initials or a date to make it theirs.'],
                ['icon' => 'sparkles', 'title' => 'Lifetime care', 'text' => 'Cleaning and polishing whenever you need it.'],
            ] as $service)
                <li class="flex flex-col items-center gap-3 text-center">
                    <x-icon :name="$service['icon']" class="size-7 text-accent" />
                    <h3 class="text-xs font-semibold tracking-nav uppercase">{{ $service['title'] }}</h3>
                    <p class="max-w-56 text-sm text-muted">{{ $service['text'] }}</p>
                </li>
            @endforeach
        </ul>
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
