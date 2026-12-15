{{--
    Page shell for the authentication screens: breadcrumb, centered heading and a bordered card.
    <x-storefront.auth-card title="Sign in" intro="Welcome back.">
        <form>…</form>
        <x-slot:footer>New here? <a href="…">Create an account</a></x-slot:footer>
    </x-storefront.auth-card>
--}}
@props([
    'title',
    'eyebrow' => 'Your account',
    'intro' => null,
])

<x-layouts.storefront :title="$title">
    <div class="container-page pt-4 pb-14 lg:pt-6 lg:pb-20">
        <nav aria-label="Breadcrumb" class="mb-8 lg:mb-12">
            <ol class="breadcrumb">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li aria-current="page" class="text-ink">{{ $title }}</li>
            </ol>
        </nav>

        <div class="mx-auto flex max-w-md flex-col gap-8">
            <header class="flex flex-col items-center gap-3 text-center">
                <p class="eyebrow text-accent">{{ $eyebrow }}</p>
                <h1 class="font-display text-h1 font-medium">{{ $title }}</h1>
                @if ($intro)
                    <p class="text-muted">{{ $intro }}</p>
                @endif
            </header>

            @if (session('status'))
                <p class="flex items-center gap-3 border border-line bg-surface px-4 py-3 text-sm" role="status">
                    <x-icon name="check" class="size-5 text-success" />
                    {{ session('status') }}
                </p>
            @endif

            <div class="border border-line p-6 md:p-8">
                {{ $slot }}
            </div>

            @isset($footer)
                <p class="text-center text-sm text-muted">{{ $footer }}</p>
            @endisset
        </div>
    </div>
</x-layouts.storefront>
