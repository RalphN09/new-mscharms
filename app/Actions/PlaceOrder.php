<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Bag;
use App\Support\Promotions\PromotionCalculator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Turn the bag into a cash-on-delivery order, in one transaction: the products are locked
 * and re-checked, prices and the discount are worked out again from the catalog, the
 * delivery fee comes from the governorate's zone, gift wrapping is charged per wrapped piece
 * (never discounted), stock goes down, and the promotion's
 * use is recorded. Anything that changed since the shopper saw the page refuses the order
 * with a message, and nothing is saved.
 */
class PlaceOrder
{
    /**
     * Unconfirmed orders one phone number may have at a time, against fake orders.
     */
    public const MAX_UNCONFIRMED_PER_PHONE = 3;

    public function __construct(private Bag $bag, private PromotionCalculator $promotions) {}

    /**
     * @param  array<string, ?string>  $details  contact and address columns (CheckoutRequest::orderDetails())
     *
     * @throws ValidationException
     */
    public function handle(array $details, ?User $user): Order
    {
        $zone = DeliveryZone::query()->active()->where('governorate', $details['governorate'])->first();

        if ($zone === null) {
            throw ValidationException::withMessages(['governorate' => 'We don’t deliver to this governorate at the moment.']);
        }

        if (Order::query()->where('phone', $details['phone'])->inStatus(OrderStatus::Placed)->count() >= self::MAX_UNCONFIRMED_PER_PHONE) {
            throw ValidationException::withMessages(['phone' => 'This number already has orders waiting for our call. We’ll be in touch shortly, or message us to add to them.']);
        }

        $order = DB::transaction(function () use ($details, $user, $zone): Order {
            $lines = $this->bag->lines();

            if ($lines->isEmpty()) {
                throw ValidationException::withMessages(['bag' => 'Your bag is empty.']);
            }

            $locked = Product::query()->whereKey($lines->pluck('product.id'))->lockForUpdate()->get()->keyBy('id');

            $lines = $lines->map(function (array $line) use ($locked): array {
                $product = $locked->get($line['product']->getKey());

                if ($product === null || ! $product->isPublished() || $product->stock_quantity < $line['quantity']) {
                    $left = $product?->isPublished() ? $product->stock_quantity : 0;

                    throw ValidationException::withMessages(['bag' => $left > 0
                        ? "Only {$left} of “{$line['product']->name}” left. Please update your bag."
                        : "“{$line['product']->name}” has just sold out. Please remove it from your bag."]);
                }

                return ['product' => $product] + $line;
            });

            $discount = $this->promotions->bestFor($lines, $user, $this->bag->promoCode());

            if ($this->bag->promoCode() !== null && $discount->codeMessage !== null) {
                throw ValidationException::withMessages(['bag' => "The code {$this->bag->promoCode()} no longer applies: {$discount->codeMessage} Remove it in your bag to continue."]);
            }

            $subtotal = Bag::subtotal($lines);
            $discountAmount = $discount->amount();
            $deliveryFee = $zone->feeFor($subtotal - $discountAmount);
            $giftWrapFee = $this->bag->giftWrapFee($lines);

            $order = Order::query()->create([
                ...$details,
                'reference' => $this->uniqueReference(),
                'user_id' => $user?->getKey(),
                'subtotal' => $subtotal,
                'discount' => $discountAmount,
                'delivery_fee' => $deliveryFee,
                'gift_wrap_fee' => $giftWrapFee,
                'total' => $subtotal - $discountAmount + $deliveryFee + $giftWrapFee,
                'payment_method' => 'cash_on_delivery',
                'promotion_id' => $discount->applied?->promotion->getKey(),
                'promo_code' => $discount->applied?->code(),
                'placed_at' => now(),
            ]);

            foreach ($lines as $line) {
                $product = $line['product'];

                $order->items()->create([
                    'product_id' => $product->getKey(),
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'size' => $line['size'],
                    'unit_price' => $product->price,
                    'quantity' => $line['quantity'],
                    'line_total' => $product->price * $line['quantity'],
                    'gift_wrap' => $line['giftWrap'],
                    'gift_note' => $line['giftNote'],
                ]);

                $product->decrement('stock_quantity', $line['quantity']);
            }

            if ($discount->applied !== null) {
                $this->promotions->redeem($discount->applied, $user, $order->reference);
            }

            return $order;
        });

        $this->bag->clear();

        return $order;
    }

    /**
     * "MC-" and 8 letters and digits, like the order factory. Not sequential, so it says
     * nothing about how many orders the store takes.
     */
    private function uniqueReference(): string
    {
        do {
            $reference = 'MC-'.Str::upper(Str::random(8));
        } while (Order::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
