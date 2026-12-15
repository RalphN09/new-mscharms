{{--
    Admin page title with optional intro and actions (slot).
    <x-admin.page-header title="Products" intro="…"><a class="btn btn-primary">…</a></x-admin.page-header>
--}}
@props([
    'title',
    'intro' => null,
])

<header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="flex flex-col gap-1">
        <h1 class="font-display text-h2 font-medium">{{ $title }}</h1>
        @if ($intro)
            <p class="max-w-2xl text-sm text-muted">{{ $intro }}</p>
        @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="flex shrink-0 flex-wrap gap-3">{{ $slot }}</div>
    @endif
</header>
