<?php

namespace App\Support\Promotions;

use App\Enums\PromotionTrigger;
use App\Models\Promotion;
use App\Models\User;
use App\Models\UserPromotionCode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Issues each new account its own single-use code from the running welcome promotion.
 */
class WelcomeOffer
{
    /**
     * Characters for personal codes: no 0/O or 1/I, so codes are easy to read and type.
     */
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const CODE_LENGTH = 6;

    /**
     * The running welcome promotion, if any. Only one can be switched on at a time.
     */
    public function current(): ?Promotion
    {
        return Promotion::query()->live()->where('trigger', PromotionTrigger::Welcome)->first();
    }

    /**
     * A switched-on welcome offer, other than the given one, that has not ended. The admin
     * refuses to switch a second one on while this returns a promotion.
     */
    public function switchedOnOtherThan(?Promotion $promotion): ?Promotion
    {
        return Promotion::query()
            ->where('trigger', PromotionTrigger::Welcome)
            ->where('is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->when($promotion?->exists, fn (Builder $query) => $query->whereKeyNot($promotion->getKey()))
            ->first();
    }

    /**
     * Give the user a personal code, or null when there is no welcome offer, the account
     * already has one, or the account existed before the offer started (it is for new accounts).
     */
    public function issueTo(User $user): ?UserPromotionCode
    {
        $promotion = $this->current();

        if ($promotion === null || $user->created_at?->lt($promotion->starts_at ?? $promotion->created_at)) {
            return null;
        }

        if ($user->promotionCodes()->where('promotion_id', $promotion->getKey())->exists()) {
            return null;
        }

        for ($attempt = 1; ; $attempt++) {
            try {
                return $user->promotionCodes()->create([
                    'promotion_id' => $promotion->getKey(),
                    'code' => $promotion->code.'-'.$this->randomSuffix(),
                ]);
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt >= 5) {
                    throw $exception;
                }
            }
        }
    }

    private function randomSuffix(): string
    {
        return collect(range(1, self::CODE_LENGTH))
            ->map(fn (): string => self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)])
            ->implode('');
    }
}
