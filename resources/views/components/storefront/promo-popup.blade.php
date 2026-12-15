{{--
    Storefront promotion pop-up, rendered once in the storefront layout.

    Shows, in order of priority:
      1. the welcome code flashed right after an account's first sign-in (once);
      2. otherwise the newest live promotion whose display is "popup",
         until the shopper dismisses it (remembered per promotion in localStorage).

    resources/js/app.js opens the <dialog>, handles Copy and remembers dismissals.
--}}
@php
    use App\Enums\PromotionTrigger;
    use App\Listeners\IssueWelcomeCode;
    use App\Models\UserPromotionCode;
    use App\Support\Promotions\PromotionCalculator;

    $welcomeCode = session(IssueWelcomeCode::FLASH_KEY);
    $personalCode = $welcomeCode
        ? UserPromotionCode::query()->with('promotion')->where('code', $welcomeCode)->first()
        : null;
    $promotion = $personalCode?->promotion ?? app(PromotionCalculator::class)->popupPromotion();
    $code = $personalCode?->code ?? $promotion?->code;
    $isWelcome = $personalCode !== null;
@endphp

@if ($promotion)
    <dialog
        class="m-auto w-[calc(100%-2rem)] max-w-md bg-canvas p-0 text-ink shadow-card backdrop:bg-ink/55"
        aria-labelledby="promo-popup-title"
        data-promo-popup
        data-promo-id="{{ $promotion->id }}"
        @if ($isWelcome) data-promo-always @endif
    >
        <div class="relative flex flex-col items-center gap-4 px-6 pt-10 pb-8 text-center sm:px-10">
            <form method="dialog" class="absolute top-2 right-2">
                <button type="submit" class="btn-icon grid place-items-center hover:text-accent" value="close">
                    <span class="sr-only">Close</span>
                    <x-icon name="close" class="size-5" />
                </button>
            </form>

            <x-icon name="gift" class="size-8 text-accent" />
            <p class="eyebrow text-accent">{{ $isWelcome ? 'Welcome to '.config('app.name') : $promotion->trigger->label() }}</p>
            <h2 id="promo-popup-title" class="font-display text-h2 font-medium text-balance">
                {{ $promotion->popup_title ?: ($isWelcome ? 'A gift for your first piece' : $promotion->name) }}
            </h2>
            <p class="font-display text-4xl font-medium text-accent">{{ $promotion->discountLabel() }}</p>
            @if ($promotion->popup_message)
                <p class="text-sm text-muted">{{ $promotion->popup_message }}</p>
            @endif

            @if ($promotion->trigger === PromotionTrigger::Automatic)
                <p class="text-sm text-muted">No code needed: it applies in your bag automatically.</p>
                <div class="mt-2 flex w-full flex-col gap-3">
                    <a href="{{ route('collections') }}" class="btn btn-primary w-full">Shop the offer</a>
                    <form method="dialog"><button type="submit" class="link-underline text-sm text-muted" value="dismiss">No thanks</button></form>
                </div>
            @else
                <div class="mt-2 flex w-full items-center justify-between gap-3 border border-dashed border-accent-bright bg-cream px-4 py-3">
                    <span class="font-semibold tracking-nav tabular-nums" data-promo-code>{{ $code }}</span>
                    <button type="button" class="link-underline text-sm" data-promo-copy>Copy</button>
                </div>
                @if ($promotion->ends_at)
                    <p class="text-xs text-muted">Valid until {{ $promotion->ends_at->format('F j, Y') }}.</p>
                @endif
                @if ($isWelcome)
                    <p class="text-xs text-muted">This code is yours alone and can be used once. You will also find it on your account page.</p>
                @endif
                <div class="mt-2 flex w-full flex-col gap-3">
                    <form method="POST" action="{{ route('cart.promo.store') }}">
                        @csrf
                        <input type="hidden" name="promo_code" value="{{ $code }}">
                        <button type="submit" class="btn btn-primary w-full">Apply to my bag</button>
                    </form>
                    <form method="dialog"><button type="submit" class="link-underline text-sm text-muted" value="dismiss">No thanks</button></form>
                </div>
            @endif
        </div>
    </dialog>
@endif
