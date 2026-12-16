{{-- Newsletter (not wired to a backend yet). $section comes from App\Support\HomePage. --}}
<section class="section-y bg-cream" aria-labelledby="newsletter-title">
    <div class="container-narrow flex flex-col items-center gap-5 text-center">
        @if ($section['eyebrow'])
            <p class="eyebrow text-accent">{{ $section['eyebrow'] }}</p>
        @endif
        <h2 id="newsletter-title" class="font-display text-h2 font-medium">{{ $section['title'] }}</h2>
        @if ($section['text'])
            <p class="max-w-md whitespace-pre-line text-muted">{{ $section['text'] }}</p>
        @endif
        <form action="#" class="mt-2 flex w-full max-w-md flex-col gap-4 sm:flex-row sm:items-end" onsubmit="return false">
            <label for="newsletter-email" class="sr-only">Email address</label>
            <input id="newsletter-email" type="email" name="email" required placeholder="Your email address" autocomplete="email" class="field-underline">
            <button type="submit" class="btn btn-primary shrink-0">{{ $section['button_label'] }}</button>
        </form>
    </div>
</section>
