<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTeamTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->owner()->create(['name' => 'Maya']);
    }

    public function test_the_team_page_lists_the_main_admin_first(): void
    {
        User::factory()->admin()->create(['name' => 'Karim', 'created_at' => now()->subYears(2)]);
        User::factory()->create(['name' => 'Customer Carla']);

        $this->actingAs($this->owner)
            ->get(route('admin.team.index'))
            ->assertOk()
            ->assertSeeInOrder(['Maya', 'Main admin', 'Karim', 'Admin'])
            ->assertDontSee('Customer Carla')
            ->assertSee('Make admin');
    }

    public function test_the_main_admin_promotes_a_customer_by_email(): void
    {
        $customer = User::factory()->create(['email' => 'karim@example.com']);

        $this->actingAs($this->owner)
            ->post(route('admin.team.store'), ['email' => ' KARIM@example.com '])
            ->assertRedirect(route('admin.team.index'));

        $this->assertSame(UserRole::Admin, $customer->fresh()->role);
        $this->actingAs($customer->fresh())->get(route('admin.products.index'))->assertOk();
    }

    public function test_unknown_emails_and_existing_admins_cannot_be_promoted(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($this->owner);

        $this->post(route('admin.team.store'), ['email' => 'nobody@example.com'])->assertSessionHasErrors('email');
        $this->post(route('admin.team.store'), ['email' => $admin->email])->assertSessionHasErrors('email');
        $this->post(route('admin.team.store'), ['email' => $this->owner->email])->assertSessionHasErrors('email');
        $this->assertSame(UserRole::Owner, $this->owner->fresh()->role);
    }

    public function test_the_main_admin_edits_demotes_and_deletes_admins(): void
    {
        $admin = User::factory()->admin()->create();
        $order = Order::factory()->for($admin)->create();
        $this->actingAs($this->owner);

        $this->put(route('admin.team.update', $admin), ['name' => 'Karim B.', 'email' => 'Karim.B@example.com'])->assertSessionHasNoErrors();
        $this->assertSame(['Karim B.', 'karim.b@example.com'], [$admin->fresh()->name, $admin->fresh()->email]);

        $this->patch(route('admin.team.demote', $admin))->assertRedirect(route('admin.team.index'));
        $this->assertSame(UserRole::Customer, $admin->fresh()->role);

        $admin->refresh()->forceFill(['role' => UserRole::Admin])->save();
        $this->delete(route('admin.team.destroy', $admin))->assertRedirect(route('admin.team.index'));

        $this->assertModelMissing($admin);
        $this->assertNull($order->fresh()->user_id);
    }

    public function test_an_email_already_in_use_is_refused_when_editing(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs($this->owner)
            ->put(route('admin.team.update', $admin), ['name' => 'X', 'email' => 'taken@example.com', 'editing' => $admin->id])
            ->assertSessionHasErrorsIn('team', 'email');
    }

    public function test_the_main_admin_hands_over_the_role(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($this->owner)->patch(route('admin.team.transfer', $admin))->assertRedirect(route('admin.team.index'));

        $this->assertSame(UserRole::Owner, $admin->fresh()->role);
        $this->assertSame(UserRole::Admin, $this->owner->fresh()->role);
        $this->actingAs($this->owner->fresh())->get(route('admin.team.index'))->assertOk()->assertSee('only the main admin can change it');
    }

    public function test_the_main_admin_cannot_change_their_own_account_or_customers_here(): void
    {
        $customer = User::factory()->create();
        $this->actingAs($this->owner);

        $this->patch(route('admin.team.demote', $this->owner))->assertSessionHasErrors('page');
        $this->delete(route('admin.team.destroy', $this->owner))->assertSessionHasErrors('page');
        $this->put(route('admin.team.update', $this->owner), ['name' => 'X', 'email' => 'x@example.com'])->assertSessionHasErrors('page');
        $this->patch(route('admin.team.transfer', $customer))->assertSessionHasErrors('page');
        $this->delete(route('admin.team.destroy', $customer))->assertSessionHasErrors('page');

        $this->assertSame(UserRole::Owner, $this->owner->fresh()->role);
        $this->assertModelExists($customer);
    }

    public function test_regular_admins_can_see_the_team_but_not_change_it(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $this->actingAs($admin);

        $this->get(route('admin.team.index'))->assertOk()->assertDontSee('Make admin')->assertDontSee('Delete account');

        $this->post(route('admin.team.store'), ['email' => $customer->email])->assertForbidden();
        $this->put(route('admin.team.update', $other), ['name' => 'X', 'email' => 'x@example.com'])->assertForbidden();
        $this->patch(route('admin.team.demote', $other))->assertForbidden();
        $this->patch(route('admin.team.transfer', $admin))->assertForbidden();
        $this->delete(route('admin.team.destroy', $this->owner))->assertForbidden();

        $this->assertSame(UserRole::Owner, $this->owner->fresh()->role);
        $this->assertSame(UserRole::Admin, $other->fresh()->role);
        $this->assertSame(UserRole::Customer, $customer->fresh()->role);
    }
}
