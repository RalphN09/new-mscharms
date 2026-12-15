{{--
    Heart toggle that adds a product to, or removes it from, the session favourites.
    <x-storefront.favourite-button :product="$product" class="size-9 rounded-full bg-canvas/90" icon-class="size-4.5" />

    Without JavaScript it is a normal form that posts and redirects back. resources/js/app.js submits it
    with fetch instead, flips the state in place and updates the header count. The add and remove routes
    share one URL, so only the hidden _method field changes.
--}}
@props([
    'product',
    'iconClass' => 'size-5',
])

@php
    /** @var \App\Models\Product $product */
    $isFavourite = in_array($product->getKey(), session(\App\Http\Controllers\FavouritesController::SESSION_KEY, []), true);
@endphp

<form method="POST" action="{{ route('favourites.store', $product) }}" class="contents" data-favourite-form>
    @csrf
    <input type="hidden" name="_method" value="{{ $isFavourite ? 'DELETE' : 'POST' }}" data-favourite-method>
    <button
        type="submit"
        {{ $attributes->class('group grid place-items-center text-ink transition-colors hover:text-accent aria-pressed:text-accent') }}
        aria-pressed="{{ $isFavourite ? 'true' : 'false' }}"
        aria-label="{{ $product->name }}: save to favourites"
        title="{{ $isFavourite ? 'Remove from favourites' : 'Save to favourites' }}"
    >
        <x-icon name="heart" :class="$iconClass.' group-aria-pressed:fill-current'" />
    </button>
</form>
