<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnershipTest extends TestCase
{
    use RefreshDatabase;

    private function register(string $email): User
    {
        $this->post(route('register.store'), [
            'name' => 'Someone',
            'email' => $email,
            'password' => 'a-Strong-passw0rd!',
            'password_confirmation' => 'a-Strong-passw0rd!',
            'role' => 'admin',
        ])->assertRedirect('/');

        auth()->logout();

        return User::query()->where('email', $email)->sole();
    }

    public function test_the_first_account_becomes_the_main_admin_and_later_ones_customers(): void
    {
        $first = $this->register('first@example.com');
        $second = $this->register('second@example.com');

        $this->assertSame(UserRole::Owner, $first->role);
        $this->assertSame(UserRole::Customer, $second->role);

        $this->actingAs($first)->get(route('admin.team.index'))->assertOk();
        $this->actingAs($second)->get(route('admin.team.index'))->assertForbidden();
    }

    public function test_existing_customers_never_claim_the_role_when_there_is_no_main_admin(): void
    {
        User::factory()->create();

        $this->assertSame(UserRole::Customer, $this->register('late@example.com')->role);
    }

    public function test_the_migration_makes_the_oldest_admin_the_main_admin_once(): void
    {
        $migration = require database_path('migrations/2026_12_16_113325_promote_oldest_admin_to_owner.php');
        $oldest = User::factory()->admin()->create(['created_at' => now()->subYear()]);
        $newer = User::factory()->admin()->create();

        $migration->up();
        $migration->up();

        $this->assertSame(UserRole::Owner, $oldest->fresh()->role);
        $this->assertSame(UserRole::Admin, $newer->fresh()->role);
    }
}
