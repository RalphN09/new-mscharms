@php
    $columns = [
        'Shop' => ['New In', 'Rings', 'Necklaces', 'Earrings', 'Bracelets', 'Gift Ideas'],
        'Client Care' => ['Contact Us', 'Shipping', 'Returns & Exchanges', 'Jewelry Care', 'Size Guide', 'FAQ'],
        'The House' => ['Our Story', 'Craftsmanship', 'Boutiques', 'Journal', 'Careers'],
    ];
@endphp

<footer class="bg-ink text-white/70">
    <div class="container-page grid grid-cols-2 gap-x-6 gap-y-12 py-16 md:grid-cols-3 lg:grid-cols-[1.4fr_1fr_1fr_1fr] lg:py-20">
        <div class="col-span-2 flex max-w-sm flex-col gap-5 md:col-span-3 lg:col-span-1">
            <a href="{{ route('home') }}" class="font-display text-2xl font-semibold tracking-[0.22em] text-white uppercase">
                {{ config('app.name') }}
            </a>
            <p class="text-sm leading-relaxed">
                Fine jewelry in gold, diamonds and pearls, designed to be worn every day and kept for a lifetime.
            </p>
            <div class="flex gap-5 text-xs tracking-nav uppercase">
                <a href="#" class="transition-colors hover:text-accent-bright">Instagram</a>
                <a href="#" class="transition-colors hover:text-accent-bright">Pinterest</a>
                <a href="#" class="transition-colors hover:text-accent-bright">TikTok</a>
            </div>
        </div>

        @foreach ($columns as $heading => $links)
            <div class="flex flex-col gap-4">
                <h2 class="eyebrow text-white">{{ $heading }}</h2>
                <ul class="flex flex-col gap-2.5 text-sm">
                    @foreach ($links as $label)
                        <li><a href="#" class="transition-colors hover:text-accent-bright">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>

    <div class="border-t border-white/10">
        <div class="container-page flex flex-col gap-3 py-6 text-xs md:flex-row md:items-center md:justify-between">
            <p>&copy; {{ now()->year }} {{ config('app.name') }}. All rights reserved.</p>
            <ul class="flex flex-wrap gap-x-6 gap-y-2">
                <li><a href="#" class="transition-colors hover:text-white">Privacy</a></li>
                <li><a href="#" class="transition-colors hover:text-white">Terms</a></li>
                <li><a href="#" class="transition-colors hover:text-white">Cookies</a></li>
            </ul>
        </div>
    </div>
</footer>
