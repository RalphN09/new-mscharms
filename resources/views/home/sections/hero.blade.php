{{-- Hero: full-bleed editorial image. $section comes from App\Support\HomePage. --}}
@use('App\Rules\SafeLink')

<section class="relative isolate overflow-hidden bg-ink" aria-labelledby="hero-title">
    <x-storefront.image
        :photo="$section['photo']"
        :mobile-photo="$section['mobile_photo']"
        :alt="$section['alt'] ?? ''"
        sizes="100vw"
        :widths="[640, 960, 1440, 1920, 2560]"
        loading="eager"
        fetchpriority="high"
        class="absolute inset-0 -z-10 size-full"
    />
    <div class="absolute inset-0 -z-10 bg-linear-to-t from-ink/85 via-ink/35 to-ink/0 md:bg-linear-to-r md:from-ink/80 md:via-ink/35 md:to-ink/0"></div>

    <div class="container-page flex h-[calc(100svh-6.5rem)] max-h-[54rem] min-h-[32rem] items-end pb-14 md:items-center md:pb-0 lg:h-[calc(100svh-10.5rem)]">
        <div class="flex max-w-xl flex-col gap-5 text-white">
            @if ($section['eyebrow'])
                <p class="eyebrow text-accent-bright">{{ $section['eyebrow'] }}</p>
            @endif
            <h1 id="hero-title" class="display-title text-white">{{ $section['title'] }}</h1>
            @if ($section['text'])
                <p class="max-w-md text-base whitespace-pre-line text-white/80 md:text-lg">{{ $section['text'] }}</p>
            @endif
            @if ($section['primary_label'] || $section['secondary_label'])
                <div class="flex flex-wrap items-center gap-x-8 gap-y-4 pt-2">
                    @if ($section['primary_label'])
                        <a href="{{ SafeLink::href($section['primary_url']) }}" class="btn btn-inverse btn-lg">{{ $section['primary_label'] }}</a>
                    @endif
                    @if ($section['secondary_label'])
                        <a href="{{ SafeLink::href($section['secondary_url']) }}" class="link-underline text-sm font-medium text-white">{{ $section['secondary_label'] }}</a>
                    @endif
                </div>
            @endif
        </div>
    </div>
</section>
