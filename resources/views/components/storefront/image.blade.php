{{--
    Responsive image from an Unsplash photo ID, or a photo uploaded in the admin
    ("uploads/…", see App\Support\ImageUploader), which is served as stored.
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
    $isUpload = \App\Support\ImageUploader::isUpload($photo);
    $url = fn (int $width): string => "https://images.unsplash.com/photo-{$photo}?auto=format&fit=crop&q=80&w={$width}";
    $srcset = $isUpload ? null : collect($widths)->map(fn (int $width): string => $url($width)." {$width}w")->implode(', ');
@endphp

<img
    src="{{ $isUpload ? asset('storage/'.$photo) : $url($widths[array_key_last($widths)]) }}"
    @if ($srcset)
        srcset="{{ $srcset }}"
        sizes="{{ $sizes }}"
    @endif
    alt="{{ $alt }}"
    loading="{{ $loading }}"
    decoding="async"
    {{ $attributes->merge(['class' => 'object-cover']) }}
>
