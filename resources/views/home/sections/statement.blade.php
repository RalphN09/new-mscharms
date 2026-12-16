{{-- Brand statement. $section comes from App\Support\HomePage. --}}
@use('App\Rules\SafeLink')

<section class="section-y">
    <div class="container-narrow flex flex-col items-center gap-6 text-center">
        @if ($section['eyebrow'])
            <p class="eyebrow text-accent">{{ $section['eyebrow'] }}</p>
        @endif
        <p class="font-display text-h2 leading-snug font-medium text-balance whitespace-pre-line">{{ $section['text'] }}</p>
        @if ($section['link_label'])
            <a href="{{ SafeLink::href($section['link_url']) }}" class="link-underline text-sm font-medium">{{ $section['link_label'] }}</a>
        @endif
    </div>
</section>
