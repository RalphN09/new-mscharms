{{--
    Eyebrow + serif title (+ optional intro and link).
    <x-storefront.section-heading eyebrow="New in" title="Latest arrivals" :link="['label' => 'View all', 'url' => '#']" />
    align="center" stacks everything centered; align="start" puts the link on the right from md up.
--}}
@props([
    'id' => null,
    'eyebrow' => null,
    'title',
    'intro' => null,
    'link' => null,
    'align' => 'start',
])

<div {{ $attributes->class([
    'flex flex-col gap-6',
    'items-center text-center' => $align === 'center',
    'md:flex-row md:items-end md:justify-between' => $align === 'start',
]) }}>
    <div @class(['flex max-w-2xl flex-col gap-3', 'items-center' => $align === 'center'])>
        @if ($eyebrow)
            <p class="eyebrow text-accent">{{ $eyebrow }}</p>
        @endif

        <h2 @if ($id) id="{{ $id }}" @endif class="font-display text-h1 font-medium">{{ $title }}</h2>

        @if ($intro)
            <p class="text-muted">{{ $intro }}</p>
        @endif
    </div>

    @if ($link)
        <a href="{{ $link['url'] }}" class="link-underline shrink-0 text-sm font-medium">{{ $link['label'] }}</a>
    @endif
</div>
