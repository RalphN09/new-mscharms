<?php

namespace App\Models;

use Database\Factories\UserPromotionCodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A personal, single-use code issued to one account by a welcome promotion.
 */
#[Fillable(['promotion_id', 'user_id', 'code', 'redeemed_at'])]
class UserPromotionCode extends Model
{
    /** @use HasFactory<UserPromotionCodeFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Promotion, $this>
     */
    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<UserPromotionCode>  $query
     */
    #[Scope]
    protected function unredeemed(Builder $query): void
    {
        $query->whereNull('redeemed_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'redeemed_at' => 'datetime',
        ];
    }
}
