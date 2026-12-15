<?php

namespace App\Support\Promotions;

use App\Enums\DiscountType;
use App\Enums\PromotionDisplay;
use App\Enums\PromotionScope;
use App\Enums\PromotionTrigger;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\PromotionRedemption;
use App\Models\User;
use App\Models\UserPromotionCode;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The single source of truth for promotions: which one applies to a bag, how much it
 * takes off, and why a code is refused. The bag uses it today; checkout will reuse it.
 *
 * Bag lines are the shape CartController builds: product, quantity (and more). Amounts
 * are integer cents and a discount never exceeds the eligible subtotal.
 *
 * @phpstan-type BagLine array{product: Product, quantity: int}
 */
class PromotionCalculator
{
    /**
     * The single discount for a bag: the shopper's code or the best automatic offer, whichever saves more.
     *
     * @param  Collection<array-key, BagLine>  $lines
     */
    public function bestFor(Collection $lines, ?User $user, ?string $code = null): BagDiscount
    {
        $automatic = $this->automaticOffers()
            ->map(fn (Promotion $promotion): PromotionResult => $this->evaluate($promotion, $lines, $user))
            ->filter(fn (PromotionResult $result): bool => $result->applies())
            ->sortByDesc('discount')
            ->first();

        if (blank($code)) {
            return new BagDiscount($automatic);
        }

        $entered = $this->evaluateCode($code, $lines, $user);

        if ($entered === null) {
            return new BagDiscount($automatic, "We don't recognise the code “{$this->normalize($code)}”.");
        }

        if (! $entered->applies()) {
            return new BagDiscount($automatic, $entered->error);
        }

        if ($automatic !== null && $automatic->discount > $entered->discount) {
            return new BagDiscount($automatic, 'A better offer is already applied to your bag.');
        }

        return new BagDiscount($entered);
    }

    /**
     * Check a typed code against the bag, or null when no promotion uses it.
     *
     * @param  Collection<array-key, BagLine>  $lines
     */
    public function evaluateCode(string $code, Collection $lines, ?User $user): ?PromotionResult
    {
        $normalized = $this->normalize($code);

        $personalCode = UserPromotionCode::query()->with('promotion')->where('code', $normalized)->first();

        if ($personalCode !== null) {
            return $this->evaluate($personalCode->promotion, $lines, $user, $personalCode);
        }

        $promotion = Promotion::query()
            ->where('trigger', PromotionTrigger::Code)
            ->where('code', $normalized)
            ->first();

        return $promotion === null ? null : $this->evaluate($promotion, $lines, $user);
    }

    /**
     * Check one promotion against a bag.
     *
     * @param  Collection<array-key, BagLine>  $lines
     */
    public function evaluate(Promotion $promotion, Collection $lines, ?User $user, ?UserPromotionCode $personalCode = null): PromotionResult
    {
        $refuse = fn (string $error): PromotionResult => new PromotionResult($promotion, error: $error, personalCode: $personalCode);

        if ($error = $this->availabilityError($promotion, $user, $personalCode)) {
            return $refuse($error);
        }

        $promotion->loadMissing(['products', 'categories']);

        $eligible = $lines->filter(fn (array $line): bool => $promotion->covers($line['product']));

        if ($eligible->isEmpty()) {
            $onlyOnSale = $promotion->exclude_sale_items
                && $lines->contains(fn (array $line): bool => $line['product']->isOnSale() && $promotion->targets($line['product']));

            return $refuse($onlyOnSale
                ? 'This code does not apply to pieces that are already on sale.'
                : 'This code does not apply to the pieces in your bag.');
        }

        $subtotal = $this->subtotal($lines);

        if ($promotion->minimum_subtotal !== null && $subtotal < $promotion->minimum_subtotal) {
            return $refuse('Add '.Money::format($promotion->minimum_subtotal - $subtotal).' more to use this code.');
        }

        return new PromotionResult(
            $promotion,
            discount: $this->discountOn($promotion, $this->subtotal($eligible)),
            personalCode: $personalCode,
        );
    }

    /**
     * Amount a promotion takes off an eligible subtotal, in cents.
     */
    public function discountOn(Promotion $promotion, int $eligibleSubtotal): int
    {
        return match ($promotion->discount_type) {
            DiscountType::Percentage => intdiv($eligibleSubtotal * min($promotion->discount_value, 100), 100),
            DiscountType::Fixed => min($promotion->discount_value, $eligibleSubtotal),
        };
    }

    /**
     * The promotion to advertise on a product page: live, opted in to hints, covering this
     * product, and saving the most on it. Welcome offers are personal, so never advertised.
     */
    public function hintFor(Product $product): ?Promotion
    {
        return Promotion::query()
            ->live()
            ->where('show_on_product_pages', true)
            ->whereIn('trigger', [PromotionTrigger::Code, PromotionTrigger::Automatic])
            ->where(fn (Builder $query) => $query
                ->where('scope', PromotionScope::Order)
                ->orWhereHas('products', fn (Builder $query) => $query->whereKey($product->getKey()))
                ->orWhereHas('categories', fn (Builder $query) => $query->whereKey($product->category_id)))
            ->with(['products', 'categories'])
            ->withCount('redemptions')
            ->get()
            ->filter(fn (Promotion $promotion): bool => $promotion->covers($product) && ! $promotion->isUsedUp())
            ->sortByDesc(fn (Promotion $promotion): int => $this->discountOn($promotion, $product->price))
            ->first();
    }

    /**
     * The newest live public promotion set to be announced in a pop-up.
     */
    public function popupPromotion(): ?Promotion
    {
        return Promotion::query()
            ->live()
            ->where('display', PromotionDisplay::Popup)
            ->whereIn('trigger', [PromotionTrigger::Code, PromotionTrigger::Automatic])
            ->withCount('redemptions')
            ->latest('updated_at')
            ->get()
            ->first(fn (Promotion $promotion): bool => ! $promotion->isUsedUp());
    }

    /**
     * Record a use on a placed order and mark a personal code as spent. Call from checkout.
     */
    public function redeem(PromotionResult $result, ?User $user, ?string $orderReference = null): PromotionRedemption
    {
        return DB::transaction(function () use ($result, $user, $orderReference): PromotionRedemption {
            $result->personalCode?->update(['redeemed_at' => now()]);

            return $result->promotion->redemptions()->create([
                'user_id' => $user?->getKey(),
                'order_reference' => $orderReference,
                'discount_amount' => $result->discount,
            ]);
        });
    }

    public function normalize(string $code): string
    {
        return mb_strtoupper(trim($code));
    }

    /**
     * Why a promotion cannot be used right now by this shopper, ignoring the bag's contents.
     */
    private function availabilityError(Promotion $promotion, ?User $user, ?UserPromotionCode $personalCode): ?string
    {
        if (! $promotion->is_active) {
            return 'This code is no longer valid.';
        }

        if ($promotion->starts_at?->isFuture()) {
            return 'This code starts on '.$promotion->starts_at->format('F j').'.';
        }

        if ($promotion->ends_at !== null && ! $promotion->ends_at->isFuture()) {
            return 'This code has expired.';
        }

        if ($promotion->trigger === PromotionTrigger::Welcome) {
            if ($personalCode === null) {
                return 'This code is no longer valid.';
            }

            if ($user === null) {
                return 'Sign in to use this code.';
            }

            if ($personalCode->user_id !== $user->getKey()) {
                return 'This code belongs to another account.';
            }

            if ($personalCode->redeemed_at !== null) {
                return 'This code has already been used.';
            }
        }

        if ($promotion->isUsedUp()) {
            return 'This code has reached its limit.';
        }

        if ($promotion->usage_limit_per_user !== null) {
            if ($user === null) {
                return 'Sign in to use this code.';
            }

            $uses = $promotion->redemptions()->where('user_id', $user->getKey())->count();

            if ($uses >= $promotion->usage_limit_per_user) {
                return 'You have already used this code.';
            }
        }

        return null;
    }

    /**
     * @param  Collection<array-key, BagLine>  $lines
     */
    private function subtotal(Collection $lines): int
    {
        return (int) $lines->sum(fn (array $line): int => $line['product']->price * $line['quantity']);
    }

    /**
     * Live automatic offers, with what they need to evaluate a bag.
     *
     * @return Collection<int, Promotion>
     */
    private function automaticOffers(): Collection
    {
        return Promotion::query()
            ->live()
            ->where('trigger', PromotionTrigger::Automatic)
            ->with(['products', 'categories'])
            ->withCount('redemptions')
            ->get();
    }
}
