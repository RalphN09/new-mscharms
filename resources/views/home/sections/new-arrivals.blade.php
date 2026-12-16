{{-- New arrivals: the eight newest published pieces. $section comes from App\Support\HomePage. --}}
@use('App\Rules\SafeLink')

<section id="new-arrivals" class="section-y scroll-mt-32" aria-labelledby="new-arrivals-title">
    <div class="container-page flex flex-col gap-10">
        <x-storefront.section-heading
            id="new-arrivals-title"
            :eyebrow="$section['eyebrow']"
            :title="$section['title']"
            :intro="$section['intro']"
            :link="$section['link_label'] ? ['label' => $section['link_label'], 'url' => SafeLink::href($section['link_url'])] : null"
        />

        <div class="product-grid md:grid-cols-2 lg:grid-cols-4">
            @foreach ($products as $product)
                <x-storefront.product-card :product="$product" />
            @endforeach
        </div>
    </div>
</section>
