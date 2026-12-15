<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\PromotionRedemption;
use App\Models\User;
use App\Models\UserPromotionCode;
use App\Support\Promotions\PromotionCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class PromotionCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private PromotionCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new PromotionCalculator;
    }

    /**
     * @param  array<int, array{0: Product, 1?: int}>  $items
     * @return Collection<int, array{product: Product, quantity: int}>
     */
    private function bag(array $items): Collection
    {
        return collect($items)->map(fn (array $item): array => ['product' => $item[0], 'quantity' => $item[1] ?? 1]);
    }

    public function test_percentage_and_fixed_discounts_in_cents(): void
    {
        $ring = Product::factory()->create(['price' => 115000]);
        $bag = $this->bag([[$ring, 2]]);

        $this->assertSame(23000, $this->calculator->evaluate(Promotion::factory()->percentage(10)->create(), $bag, null)->discount);
        $this->assertSame(5000, $this->calculator->evaluate(Promotion::factory()->fixed(5000)->create(), $bag, null)->discount);
    }

    public function test_fixed_discount_never_exceeds_the_eligible_subtotal(): void
    {
        $studs = Product::factory()->create(['price' => 30000]);

        $result = $this->calculator->evaluate(Promotion::factory()->fixed(50000)->create(), $this->bag([[$studs]]), null);

        $this->assertSame(30000, $result->discount);
    }

    public function test_product_and_category_scopes_only_discount_their_pieces(): void
    {
        $earrings = Category::factory()->create();
        $hoops = Product::factory()->for($earrings)->create(['price' => 100000]);
        $ring = Product::factory()->create(['price' => 200000]);
        $bag = $this->bag([[$hoops], [$ring]]);

        $byCategory = Promotion::factory()->percentage(20)->forCategories($earrings)->create();
        $byProduct = Promotion::factory()->fixed(15000)->forProducts($ring)->create();

        $this->assertSame(20000, $this->calculator->evaluate($byCategory, $bag, null)->discount);
        $this->assertSame(15000, $this->calculator->evaluate($byProduct, $bag, null)->discount);

        $result = $this->calculator->evaluate($byCategory, $this->bag([[$ring]]), null);
        $this->assertFalse($result->applies());
        $this->assertSame('This code does not apply to the pieces in your bag.', $result->error);
    }

    public function test_sale_items_can_be_excluded(): void
    {
        $sale = Product::factory()->onSale(price: 64000, compareAtPrice: 78000)->create();
        $full = Product::factory()->create(['price' => 100000]);
        $promotion = Promotion::factory()->percentage(10)->excludingSaleItems()->create();

        $this->assertSame(10000, $this->calculator->evaluate($promotion, $this->bag([[$sale], [$full]]), null)->discount);
        $this->assertSame(
            'This code does not apply to pieces that are already on sale.',
            $this->calculator->evaluate($promotion, $this->bag([[$sale]]), null)->error,
        );
    }

    public function test_minimum_spend_uses_the_whole_bag(): void
    {
        $pendant = Product::factory()->create(['price' => 64000]);
        $promotion = Promotion::factory()->fixed(5000)->create(['minimum_subtotal' => 100000]);

        $this->assertSame('Add $360 more to use this code.', $this->calculator->evaluate($promotion, $this->bag([[$pendant]]), null)->error);
        $this->assertTrue($this->calculator->evaluate($promotion, $this->bag([[$pendant, 2]]), null)->applies());
    }

    public function test_schedule_pause_and_usage_limits(): void
    {
        $bag = $this->bag([[Product::factory()->create()]]);
        $user = User::factory()->create();

        $this->assertSame('This code has expired.', $this->calculator->evaluate(Promotion::factory()->expired()->create(), $bag, null)->error);
        $this->assertStringStartsWith('This code starts on', $this->calculator->evaluate(Promotion::factory()->scheduled()->create(), $bag, null)->error);
        $this->assertSame('This code is no longer valid.', $this->calculator->evaluate(Promotion::factory()->paused()->create(), $bag, null)->error);

        $limited = Promotion::factory()->create(['usage_limit' => 1]);
        PromotionRedemption::create(['promotion_id' => $limited->id, 'discount_amount' => 100]);
        $this->assertSame('This code has reached its limit.', $this->calculator->evaluate($limited, $bag, $user)->error);

        $perUser = Promotion::factory()->create(['usage_limit_per_user' => 1]);
        $this->assertSame('Sign in to use this code.', $this->calculator->evaluate($perUser, $bag, null)->error);
        $this->assertTrue($this->calculator->evaluate($perUser, $bag, $user)->applies());
        PromotionRedemption::create(['promotion_id' => $perUser->id, 'user_id' => $user->id, 'discount_amount' => 100]);
        $this->assertSame('You have already used this code.', $this->calculator->evaluate($perUser, $bag, $user)->error);
    }

    public function test_codes_are_case_insensitive_and_automatic_or_welcome_prefixes_are_not_codes(): void
    {
        $bag = $this->bag([[Product::factory()->create(['price' => 100000])]]);
        Promotion::factory()->percentage(10)->create(['code' => 'soleil10']);
        Promotion::factory()->welcome('WELCOME')->create();

        $this->assertSame(10000, $this->calculator->evaluateCode('  Soleil10 ', $bag, null)?->discount);
        $this->assertNull($this->calculator->evaluateCode('WELCOME', $bag, null));
        $this->assertNull($this->calculator->evaluateCode('NOPE', $bag, null));
    }

    public function test_welcome_codes_only_work_once_for_their_owner(): void
    {
        $owner = User::factory()->create();
        $code = UserPromotionCode::factory()->for($owner)->create(['code' => 'WELCOME-ABC123']);
        $bag = $this->bag([[Product::factory()->create(['price' => 100000])]]);

        $this->assertSame('Sign in to use this code.', $this->calculator->evaluateCode('welcome-abc123', $bag, null)->error);
        $this->assertSame('This code belongs to another account.', $this->calculator->evaluateCode('WELCOME-ABC123', $bag, User::factory()->create())->error);

        $result = $this->calculator->evaluateCode('WELCOME-ABC123', $bag, $owner);
        $this->assertTrue($result->applies());
        $this->assertSame('WELCOME-ABC123', $result->code());

        $this->calculator->redeem($result, $owner, 'ORDER-1');

        $this->assertNotNull($code->fresh()->redeemed_at);
        $this->assertSame(1, $code->promotion->redemptions()->count());
        $this->assertSame('This code has already been used.', $this->calculator->evaluateCode('WELCOME-ABC123', $bag, $owner)->error);
    }

    public function test_best_offer_wins_between_a_code_and_automatic_offers(): void
    {
        $bag = $this->bag([[Product::factory()->create(['price' => 100000])]]);
        $automatic = Promotion::factory()->automatic()->percentage(15)->create();
        Promotion::factory()->percentage(10)->create(['code' => 'SMALL']);
        $big = Promotion::factory()->percentage(25)->create(['code' => 'BIG']);

        $this->assertTrue($this->calculator->bestFor($bag, null)->applied->promotion->is($automatic));

        $small = $this->calculator->bestFor($bag, null, 'small');
        $this->assertTrue($small->applied->promotion->is($automatic));
        $this->assertSame('A better offer is already applied to your bag.', $small->codeMessage);

        $better = $this->calculator->bestFor($bag, null, 'BIG');
        $this->assertTrue($better->applied->promotion->is($big));
        $this->assertSame(25000, $better->amount());

        $unknown = $this->calculator->bestFor($bag, null, 'missing');
        $this->assertSame(15000, $unknown->amount());
        $this->assertSame('We don\'t recognise the code “MISSING”.', $unknown->codeMessage);
    }

    public function test_product_hint_picks_the_biggest_live_saving_that_covers_the_product(): void
    {
        $earrings = Category::factory()->create();
        $hoops = Product::factory()->for($earrings)->create(['price' => 100000]);

        $orderWide = Promotion::factory()->percentage(10)->create(['show_on_product_pages' => true]);
        $best = Promotion::factory()->forCategories($earrings)->fixed(20000)->create(['show_on_product_pages' => true]);
        Promotion::factory()->percentage(50)->create(['show_on_product_pages' => false]);
        Promotion::factory()->percentage(40)->expired()->create(['show_on_product_pages' => true]);
        Promotion::factory()->welcome()->percentage(30)->create(['show_on_product_pages' => true]);

        $this->assertTrue($this->calculator->hintFor($hoops)?->is($best));
        $this->assertTrue($this->calculator->hintFor(Product::factory()->create(['price' => 100000]))?->is($orderWide));
    }
}
