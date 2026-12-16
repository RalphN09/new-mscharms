{{--
    One enlarged-photo viewer for the page. Any button marked [data-lightbox-open] that wraps an
    <img> opens it: resources/js/app.js copies that image's largest source and the button's
    data-lightbox-caption. It is a modal on top of the page, so closing it leaves the page
    (search terms, filters, ticks and scroll position) exactly as it was.
    <x-admin.photo-lightbox />
--}}
<dialog
    class="m-auto w-[calc(100%-2rem)] max-w-2xl bg-canvas p-0 text-ink shadow-card backdrop:bg-ink/75"
    aria-labelledby="photo-lightbox-caption"
    data-lightbox
>
    <form method="dialog" class="absolute top-2 right-2 z-10">
        <button type="submit" class="grid size-10 place-items-center rounded-control bg-canvas/90 shadow-card hover:text-accent">
            <span class="sr-only">Close</span>
            <x-icon name="close" class="size-5" />
        </button>
    </form>
    <img alt="" class="block max-h-[80vh] w-full bg-surface object-contain" data-lightbox-image>
    <p id="photo-lightbox-caption" class="px-4 py-3 text-sm font-medium" data-lightbox-caption></p>
</dialog>
