<?php

namespace App\Http\Controllers;

use App\Models\DeliveryZone;
use App\Models\Product;
use App\Models\Promotion;
use App\Support\Bag;
use App\Support\GiftWrapping;
use App\Support\Money;
use App\Support\Promotions\PromotionCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The bag page and its actions. The bag itself (session lines, pricing, discount)
 * lives in App\Support\Bag, shared with checkout.
 */
class CartController extends Controller
{
    public const SESSION_KEY = Bag::SESSION_KEY;

    public const MAX_QUANTITY = Bag::MAX_QUANTITY;

    public const PROMO_SESSION_KEY = Bag::PROMO_SESSION_KEY;

    /**
     * Session key listing promotions already counted in `times_applied` for this visitor.
     */
    public const COUNTED_PROMOTIONS_SESSION_KEY = 'cart_promotions_counted';

    public function show(Request $request, Bag $bag, GiftWrapping $giftWrapping): View
    {
        $lines = $bag->lines();
        $subtotal = Bag::subtotal($lines);
        $discount = $bag->discount($lines, $request->user());
        $giftWrapFee = $bag->giftWrapFee($lines);

        if ($discount->applied !== null) {
            $this->countApplication($request, $discount->applied->promotion);
        }

        return view('cart.show', [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $subtotal - $discount->amount() + $giftWrapFee,
            'giftWrapFee' => $giftWrapFee,
            'giftWrapping' => $giftWrapping->isOffered() ? ['fee' => $giftWrapping->fee()] : null,
            'itemCount' => $lines->sum('quantity'),
            'promoCode' => $bag->promoCode(),
            'lowestDeliveryFee' => DeliveryZone::query()->active()->min('fee'),
        ]);
    }

    /**
     * Apply a promo code. It is saved only if it discounts the bag now, or if the bag is empty
     * (from the pop-up, before shopping), in which case it is checked once pieces are added.
     */
    public function applyPromo(Request $request, Bag $bag, PromotionCalculator $promotions): RedirectResponse
    {
        $validated = $request->validate([
            'promo_code' => ['required', 'string', 'max:60'],
        ], ['promo_code.required' => 'Enter a promo code.']);

        $code = $promotions->normalize($validated['promo_code']);
        $lines = $bag->lines();

        if ($lines->isEmpty()) {
            $request->session()->put(self::PROMO_SESSION_KEY, $code);

            return to_route('cart.show')->with('status', "The code {$code} is saved and will apply when you add pieces to your bag.");
        }

        $discount = $promotions->bestFor($lines, $request->user(), $code);

        if ($discount->codeMessage !== null) {
            return to_route('cart.show')->withErrors(['promo_code' => $discount->codeMessage])->withInput();
        }

        $request->session()->put(self::PROMO_SESSION_KEY, $code);

        return to_route('cart.show')->with('status', "The code {$code} was applied: you save ".Money::format($discount->amount()).'.');
    }

    public function removePromo(Request $request): RedirectResponse
    {
        $request->session()->forget(self::PROMO_SESSION_KEY);

        return to_route('cart.show')->with('status', 'The promo code was removed.');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_QUANTITY],
        ]);

        $product = Product::query()->published()->find($validated['product_id']);

        if (! $product || ! $product->stock_status->isPurchasable()) {
            return back()->withErrors(['product_id' => 'Sorry, this piece is no longer available.']);
        }

        ['size' => $size] = $request->validate([
            'size' => $product->sizes
                ? ['required', 'string', Rule::in($product->sizes)]
                : ['prohibited'],
        ], ['size.required' => 'Please select your size.']) + ['size' => null];

        $key = $this->lineKey($product, $size);
        $cart = $request->session()->get(self::SESSION_KEY, []);
        $quantity = ($cart[$key]['quantity'] ?? 0) + ($validated['quantity'] ?? 1);

        $cart[$key] = [
            'product_id' => $product->getKey(),
            'size' => $size,
            'quantity' => min($quantity, Bag::maxQuantityFor($product)),
            'gift_wrap' => $cart[$key]['gift_wrap'] ?? false,
            'gift_note' => $cart[$key]['gift_note'] ?? null,
        ];

        $request->session()->put(self::SESSION_KEY, $cart);

        return to_route('cart.show')->with('status', "{$product->name} was added to your bag.");
    }

    public function update(Request $request, string $line): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:'.self::MAX_QUANTITY],
        ]);

        $cart = $request->session()->get(self::SESSION_KEY, []);

        abort_unless(isset($cart[$line]), 404);

        $cart[$line]['quantity'] = $validated['quantity'];
        $request->session()->put(self::SESSION_KEY, $cart);

        return to_route('cart.show')->with('status', 'Your bag was updated.');
    }

    /**
     * Gift wrap one line (every piece of it) or not, with an optional card note.
     */
    public function updateGift(Request $request, string $line, GiftWrapping $giftWrapping): RedirectResponse
    {
        $validated = $request->validate([
            'gift_wrap' => ['required', 'boolean'],
            'gift_note' => ['nullable', 'string', 'max:'.GiftWrapping::NOTE_MAX_LENGTH],
        ], ['gift_note.max' => 'Keep the note to '.GiftWrapping::NOTE_MAX_LENGTH.' characters or fewer.']);

        $cart = $request->session()->get(self::SESSION_KEY, []);

        abort_unless(isset($cart[$line]) && $giftWrapping->isOffered(), 404);

        $wrap = (bool) $validated['gift_wrap'];
        $note = trim((string) ($validated['gift_note'] ?? ''));

        $cart[$line]['gift_wrap'] = $wrap;
        $cart[$line]['gift_note'] = $wrap && $note !== '' ? $note : null;
        $request->session()->put(self::SESSION_KEY, $cart);

        return to_route('cart.show')->with('status', match (true) {
            ! $wrap => 'Gift wrapping was removed.',
            $request->has('gift_note') => 'Your gift note was saved.',
            $cart[$line]['quantity'] > 1 => 'These pieces will be gift wrapped.',
            default => 'This piece will be gift wrapped.',
        });
    }

    public function destroy(Request $request, string $line): RedirectResponse
    {
        $cart = $request->session()->get(self::SESSION_KEY, []);

        abort_unless(isset($cart[$line]), 404);

        unset($cart[$line]);
        $request->session()->put(self::SESSION_KEY, $cart);

        return to_route('cart.show')->with('status', 'The piece was removed from your bag.');
    }

    /**
     * Count a promotion once per visitor session the first time it discounts their bag.
     */
    private function countApplication(Request $request, Promotion $promotion): void
    {
        $counted = $request->session()->get(self::COUNTED_PROMOTIONS_SESSION_KEY, []);

        if (in_array($promotion->getKey(), $counted, true)) {
            return;
        }

        $promotion->increment('times_applied');
        $request->session()->put(self::COUNTED_PROMOTIONS_SESSION_KEY, [...$counted, $promotion->getKey()]);
    }

    private function lineKey(Product $product, ?string $size): string
    {
        return substr(hash('sha256', $product->getKey().'|'.$size), 0, 12);
    }
}
