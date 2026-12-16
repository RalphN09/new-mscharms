{{-- Editorial picture: full-bleed, 4:3 on mobile, banner from md. $section comes from App\Support\HomePage. --}}
<figure class="aspect-[4/3] bg-cream md:aspect-banner">
    <x-storefront.image
        :photo="$section['photo']"
        :alt="$section['alt'] ?? ''"
        sizes="100vw"
        :widths="[640, 1024, 1600, 2400]"
        class="size-full"
    />
</figure>
