{{--
    Responsive image from an Unsplash photo ID, or a photo uploaded in the admin
    ("uploads/…", see App\Support\ImageUploader), which is served as stored.
    <x-storefront.image photo="1598560917807-1bae44bd2be8" alt="…" sizes="(min-width: 1024px) 25vw, 50vw" />
    mobile-photo swaps in another picture below the md breakpoint (e.g. a tall crop for phones).
--}}
@props([
    'photo',
    'mobilePhoto' => null,
    'alt' => '',
    'sizes' => '100vw',
    'widths' => [400, 800, 1200],
    'loading' => 'lazy',
])

@php
    $isUpload = \App\Support\ImageUploader::isUpload(...);
    $url = fn (?string $id, int $width): string => "https://images.unsplash.com/photo-{$id}?auto=format&fit=crop&q=80&w={$width}";
    $srcset = fn (?string $id): ?string => $isUpload($id) ? null : collect($widths)->map(fn (int $width): string => $url($id, $width)." {$width}w")->implode(', ');
    $src = fn (?string $id): string => $isUpload($id) ? asset('storage/'.$id) : $url($id, $widths[array_key_last($widths)]);
@endphp

@if ($mobilePhoto)
    <picture>
        <source media="(max-width: 767px)" srcset="{{ $srcset($mobilePhoto) ?? $src($mobilePhoto) }}" sizes="{{ $sizes }}">
@endif
<img
    src="{{ $src($photo) }}"
    @if ($srcset($photo))
        srcset="{{ $srcset($photo) }}"
        sizes="{{ $sizes }}"
    @endif
    alt="{{ $alt }}"
    loading="{{ $loading }}"
    decoding="async"
    {{ $attributes->merge(['class' => 'object-cover']) }}
>
@if ($mobilePhoto)
    </picture>
@endif
