{{--
    The admin's pop-up message (App\Support\SiteMessage), rendered by the storefront layout.
    resources/js/app.js opens it according to data-frequency (once | session | always), and
    while it opens the promotion pop-up waits for another page.
    <x-storefront.site-message :message="$siteMessage" />
--}}
@use('App\Rules\SafeLink')

@props([
    'message',
])

<dialog
    class="m-auto w-[calc(100%-2rem)] max-w-md bg-canvas p-0 text-ink shadow-card backdrop:bg-ink/55"
    aria-labelledby="site-message-title"
    data-site-message
    data-frequency="{{ $message['frequency'] }}"
    data-version="{{ $message['version'] }}"
>
    <form method="dialog" class="absolute top-2 right-2 z-10">
        <button type="submit" class="grid size-10 place-items-center rounded-control bg-canvas/90 hover:text-accent" value="close">
            <span class="sr-only">Close</span>
            <x-icon name="close" class="size-5" />
        </button>
    </form>

    @if ($message['image'])
        <x-storefront.image :photo="$message['image']" alt="" :widths="[480, 960]" sizes="28rem" class="aspect-[4/3] w-full" />
    @endif

    <div @class(['flex flex-col items-center gap-4 px-6 pb-8 text-center sm:px-10', 'pt-8' => $message['image'], 'pt-12' => ! $message['image']])>
        <h2 id="site-message-title" class="font-display text-h2 font-medium text-balance">{{ $message['title'] }}</h2>
        @if ($message['message'])
            <p class="text-sm whitespace-pre-line text-muted">{{ $message['message'] }}</p>
        @endif
        <div class="mt-2 flex w-full flex-col items-center gap-3">
            @if ($message['button_label'])
                <a href="{{ SafeLink::href($message['button_url']) }}" class="btn btn-primary w-full">{{ $message['button_label'] }}</a>
            @endif
            <form method="dialog">
                <button type="submit" @class(['text-sm', 'link-underline text-muted' => $message['button_label'], 'btn btn-outline' => ! $message['button_label']]) value="dismiss">Close</button>
            </form>
        </div>
    </div>
</dialog>
