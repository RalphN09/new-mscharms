<?php

namespace App\Support;

use App\Models\Product;
use App\Models\User;
use App\Support\Promotions\BagDiscount;
use App\Support\Promotions\PromotionCalculator;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * The shopping bag kept in the session, shared by the bag page and checkout.
 *
 * The session holds only product IDs, sizes and quantities, plus the promo code the
 * shopper entered. Prices, stock, availability and the discount are always re-read
 * from the catalog, so a line can never show a stale price or exceed what is in stock.
 *
 * Each line can be gift wrapped (per piece, at GiftWrapping::fee() each) with an optional card note.
 *
 * @phpstan-type BagLine array{key: string, product: Product, size: ?string, quantity: int, maxQuantity: int, giftWrap: bool, giftNote: ?string}
 */
class Bag
{
    /**
     * Session key holding the bag lines.
     */
    public const SESSION_KEY = 'cart';

    /**
     * Session key holding the promo code the shopper entered. Only the code is stored;
     * the discount is recalculated from the catalog on every request.
     */
    public const PROMO_SESSION_KEY = 'cart_promo_code';

    /**
     * Most units of one line a customer can order at once.
     */
    public const MAX_QUANTITY = 10;

    public function __construct(private Session $session, private PromotionCalculator $promotions, private GiftWrapping $giftWrapping) {}

    /**
     * Resolve the session lines against the catalog. Lines whose product is gone,
     * unpublished or sold out are dropped (with a notice), and quantities are capped to stock.
     *
     * @return Collection<string, BagLine>
     */
    public function lines(): Collection
    {
        $cart = $this->session->get(self::SESSION_KEY, []);

        $products = Product::query()
            ->published()
            ->whereKey(array_column($cart, 'product_id'))
            ->get()
            ->keyBy('id');

        $wrappingOffered = $this->giftWrapping->isOffered();

        $lines = collect($cart)
            ->map(function (array $line, string $key) use ($products, $wrappingOffered): ?array {
                $product = $products->get($line['product_id']);

                if (! $product || ! $product->stock_status->isPurchasable()) {
                    return null;
                }

                $maxQuantity = self::maxQuantityFor($product);

                return [
                    'key' => $key,
                    'product' => $product,
                    'size' => $line['size'],
                    'quantity' => min($line['quantity'], $maxQuantity),
                    'maxQuantity' => $maxQuantity,
                    'giftWrap' => $wrappingOffered && ($line['gift_wrap'] ?? false),
                    'giftNote' => $wrappingOffered && ($line['gift_wrap'] ?? false) ? ($line['gift_note'] ?? null) : null,
                ];
            })
            ->filter();

        if ($lines->count() !== count($cart)) {
            $this->session->now('notice', 'Some pieces are no longer available and were removed from your bag.');
        }

        $this->session->put(self::SESSION_KEY, $lines
            ->map(fn (array $line): array => [
                'product_id' => $line['product']->getKey(),
                'size' => $line['size'],
                'quantity' => $line['quantity'],
                'gift_wrap' => $cart[$line['key']]['gift_wrap'] ?? false,
                'gift_note' => $cart[$line['key']]['gift_note'] ?? null,
            ])
            ->all());

        return $lines;
    }

    /**
     * @param  Collection<array-key, array{product: Product, quantity: int}>  $lines
     */
    public static function subtotal(Collection $lines): int
    {
        return (int) $lines->sum(fn (array $line): int => $line['product']->price * $line['quantity']);
    }

    /**
     * Gift wrapping for the wrapped lines: the fee for every wrapped piece.
     *
     * @param  Collection<array-key, array{quantity: int, giftWrap: bool}>  $lines
     */
    public function giftWrapFee(Collection $lines): int
    {
        return $lines->where('giftWrap', true)->sum('quantity') * $this->giftWrapping->fee();
    }

    /**
     * The bag's single discount: the entered code or the best automatic offer. A code that
     * no longer applies is dropped from the session, with a notice saying why.
     *
     * @param  Collection<string, BagLine>  $lines
     */
    public function discount(Collection $lines, ?User $user): BagDiscount
    {
        $code = $this->promoCode();
        $discount = $this->promotions->bestFor($lines, $user, $lines->isEmpty() ? null : $code);

        if ($lines->isNotEmpty() && $code !== null && $discount->codeMessage !== null) {
            $this->session->forget(self::PROMO_SESSION_KEY);
            $this->session->now('promo_notice', "The code {$code} was removed: {$discount->codeMessage}");
        }

        return $discount;
    }

    public function promoCode(): ?string
    {
        return $this->session->get(self::PROMO_SESSION_KEY);
    }

    /**
     * Empty the bag and forget the promo code, once an order is placed.
     */
    public function clear(): void
    {
        $this->session->forget([self::SESSION_KEY, self::PROMO_SESSION_KEY]);
    }

    public static function maxQuantityFor(Product $product): int
    {
        return min($product->stock_quantity, self::MAX_QUANTITY);
    }
}
