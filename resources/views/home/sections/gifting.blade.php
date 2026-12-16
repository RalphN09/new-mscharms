{{-- Gifting: full-bleed image with overlaid card. $section comes from App\Support\HomePage. --}}
@use('App\Rules\SafeLink')

<section class="relative pb-12 md:pb-0" aria-labelledby="gifting-title">
    <div class="aspect-[4/3] md:aspect-banner">
        <x-storefront.image
            :photo="$section['photo']"
            :alt="$section['alt'] ?? ''"
            sizes="100vw"
            :widths="[640, 1024, 1600, 2400]"
            class="size-full object-[center_30%]"
        />
    </div>

    <div class="md:absolute md:inset-0 md:flex md:items-center">
        <div class="container-page">
            <div class="relative -mt-12 flex flex-col gap-5 bg-canvas p-8 shadow-card md:mt-0 md:max-w-md md:p-10">
                @if ($section['eyebrow'])
                    <p class="eyebrow text-accent">{{ $section['eyebrow'] }}</p>
                @endif
                <h2 id="gifting-title" class="font-display text-h2 font-medium">{{ $section['title'] }}</h2>
                @if ($section['text'])
                    <p class="whitespace-pre-line text-muted">{{ $section['text'] }}</p>
                @endif
                @if ($section['primary_label'] || $section['secondary_label'])
                    <div class="flex flex-wrap gap-3">
                        @if ($section['primary_label'])
                            <a href="{{ SafeLink::href($section['primary_url']) }}" class="btn btn-primary">{{ $section['primary_label'] }}</a>
                        @endif
                        @if ($section['secondary_label'])
                            <a href="{{ SafeLink::href($section['secondary_url']) }}" class="btn btn-secondary">{{ $section['secondary_label'] }}</a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
