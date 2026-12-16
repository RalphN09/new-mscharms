<?php

namespace Tests\Feature;

use App\Listeners\IssueWelcomeCode;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\User;
use App\Models\UserPromotionCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WelcomeOfferTest extends TestCase
{
    use RefreshDatabase;

    private function register(string $email = 'ada@example.com'): void
    {
        $this->post(route('register.store'), [
            'name' => 'Ada Lovelace',
            'email' => $email,
            'password' => 'a-Strong-passw0rd!',
            'password_confirmation' => 'a-Strong-passw0rd!',
        ]);
    }

    public function test_registering_issues_a_personal_code_and_greets_with_a_pop_up(): void
    {
        $welcome = Promotion::factory()->welcome('HELLO')->percentage(10)->create([
            'created_at' => now()->subDay(),
            'popup_title' => 'A gift for your first piece',
        ]);
        User::factory()->owner()->create();

        $this->register();

        $code = UserPromotionCode::query()->sole();
        $this->assertTrue($code->promotion->is($welcome));
        $this->assertMatchesRegularExpression('/^HELLO-[A-HJ-NP-Z2-9]{6}$/', $code->code);
        $this->assertSame($code->code, session(IssueWelcomeCode::FLASH_KEY));

        $this->get(route('home'))
            ->assertSee('data-promo-popup', escape: false)
            ->assertSee('data-promo-always', escape: false)
            ->assertSee('A gift for your first piece')
            ->assertSee($code->code);

        $this->get(route('home'))->assertDontSee($code->code);
    }

    public function test_the_code_is_issued_once_and_not_to_accounts_older_than_the_offer(): void
    {
        $user = User::factory()->create(['created_at' => now()->subMinute()]);
        $veteran = User::factory()->create(['email' => 'old@example.com', 'created_at' => now()->subYear()]);
        Promotion::factory()->welcome()->create(['created_at' => now()->subHour()]);

        foreach ([1, 2] as $signIn) {
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
            $this->post(route('logout'));
        }

        $this->post(route('login.store'), ['email' => 'old@example.com', 'password' => 'password']);

        $this->assertSame(1, $user->promotionCodes()->count());
        $this->assertSame(0, $veteran->promotionCodes()->count());
    }

    public function test_no_code_without_a_live_welcome_offer(): void
    {
        Promotion::factory()->welcome()->paused()->create(['created_at' => now()->subDay()]);

        $this->register();

        $this->assertSame(0, UserPromotionCode::query()->count());
    }

    public function test_the_account_page_lists_unused_codes_and_the_owner_can_apply_one(): void
    {
        $user = User::factory()->create();
        $code = UserPromotionCode::factory()->for($user)->create(['code' => 'WELCOME-ABC234']);
        UserPromotionCode::factory()->for($user)->redeemed()->create(['code' => 'WELCOME-USED99']);

        $this->actingAs($user)
            ->get(route('account'))
            ->assertSee('Your offers')
            ->assertSee('WELCOME-ABC234')
            ->assertDontSee('WELCOME-USED99');

        $this->post(route('cart.items.store'), ['product_id' => Product::factory()->create(['price' => 100000])->id]);

        $this->post(route('cart.promo.store'), ['promo_code' => $code->code])
            ->assertSessionHas('status', 'The code WELCOME-ABC234 was applied: you save $100.');
    }

    public function test_someone_else_cannot_use_a_personal_code(): void
    {
        UserPromotionCode::factory()->create(['code' => 'WELCOME-ABC234']);
        $this->post(route('cart.items.store'), ['product_id' => Product::factory()->create()->id]);

        $this->post(route('cart.promo.store'), ['promo_code' => 'WELCOME-ABC234'])
            ->assertSessionHasErrors(['promo_code' => 'Sign in to use this code.']);

        $this->actingAs(User::factory()->create())
            ->post(route('cart.promo.store'), ['promo_code' => 'WELCOME-ABC234'])
            ->assertSessionHasErrors(['promo_code' => 'This code belongs to another account.']);
    }
}
