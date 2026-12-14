{{--
    Responsive Unsplash image.
    <x-storefront.image photo="1598560917807-1bae44bd2be8" alt="…" sizes="(min-width: 1024px) 25vw, 50vw" />
--}}
@props([
    'photo',
    'alt' => '',
    'sizes' => '100vw',
    'widths' => [400, 800, 1200],
    'loading' => 'lazy',
])

@php
    $url = fn (int $width): string => "https://images.unsplash.com/photo-{$photo}?auto=format&fit=crop&q=80&w={$width}";
    $srcset = collect($widths)->map(fn (int $width): string => $url($width)." {$width}w")->implode(', ');
@endphp

<img
    src="{{ $url($widths[array_key_last($widths)]) }}"
    srcset="{{ $srcset }}"
    sizes="{{ $sizes }}"
    alt="{{ $alt }}"
    loading="{{ $loading }}"
    decoding="async"
    {{ $attributes->merge(['class' => 'object-cover']) }}
>
