<?php

namespace Tests\Feature;

use App\Http\Controllers\CartController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_sign_in_and_returned_afterwards(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.com']);

        $this->get(route('account'))->assertRedirect(route('login'));

        $this->post(route('login.store'), ['email' => 'ada@example.com', 'password' => 'password'])
            ->assertRedirect(route('account'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_signed_in_customers_see_their_overview(): void
    {
        $user = User::factory()->create([
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'created_at' => '2026-03-10 12:00:00',
        ]);

        $this->actingAs($user)
            ->withSession([CartController::SESSION_KEY => ['line' => ['product_id' => 1, 'size' => null, 'quantity' => 2]]])
            ->get(route('account'))
            ->assertOk()
            ->assertViewIs('account.show')
            ->assertSee('Welcome back, Ada')
            ->assertSeeInOrder(['Name', 'Ada Lovelace', 'Email', 'ada@example.com', 'Member since', 'March 2026'])
            ->assertSee("You haven't placed any orders yet.", escape: false)
            ->assertSee('2 pieces waiting in your bag.')
            ->assertSee('action="'.route('logout').'"', escape: false);
    }

    public function test_signing_out_ends_the_session(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_header_links_to_the_account_page(): void
    {
        $this->get(route('home'))
            ->assertSee('href="'.route('account').'"', escape: false);
    }
}
