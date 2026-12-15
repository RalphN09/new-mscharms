<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function guestScreens(): array
    {
        return [
            'sign in' => ['login', 'Sign in'],
            'register' => ['register', 'Create an account'],
            'forgot password' => ['password.request', 'Reset your password'],
        ];
    }

    #[DataProvider('guestScreens')]
    public function test_guest_screens_render(string $routeName, string $title): void
    {
        $this->get(route($routeName))
            ->assertOk()
            ->assertSee("<title>{$title}", escape: false)
            ->assertSee('name="_token"', escape: false);
    }

    public function test_signed_in_customers_are_redirected_away_from_guest_screens(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('login'))
            ->assertRedirect(route('home'));
    }

    public function test_customers_can_sign_in(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.com']);

        $this->post(route('login.store'), ['email' => 'ADA@example.com', 'password' => 'password'])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_shows_an_error_on_the_form(): void
    {
        User::factory()->create(['email' => 'ada@example.com']);

        $this->from(route('login'))
            ->followingRedirects()
            ->post(route('login.store'), ['email' => 'ada@example.com', 'password' => 'wrong-password'])
            ->assertOk()
            ->assertSee(__('auth.failed'))
            ->assertSee('aria-invalid="true"', escape: false)
            ->assertSee('value="ada@example.com"', escape: false);

        $this->assertGuest();
    }

    public function test_customers_can_register(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Ada Lovelace',
            'email' => 'Ada@Example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ])->assertRedirect('/');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['name' => 'Ada Lovelace', 'email' => 'ada@example.com']);
    }

    public function test_registration_validates_the_form(): void
    {
        User::factory()->create(['email' => 'ada@example.com']);

        $this->from(route('register'))
            ->followingRedirects()
            ->post(route('register.store'), [
                'name' => '',
                'email' => 'ada@example.com',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])
            ->assertOk()
            ->assertSee('The name field is required.')
            ->assertSee('The email has already been taken.')
            ->assertSee('aria-describedby="password-hint password-error"', escape: false);

        $this->assertGuest();
    }

    public function test_password_reset_link_can_be_requested(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', __(Password::RESET_LINK_SENT));

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $this->get($notification->toMail($user)->actionUrl)
                ->assertOk()
                ->assertSee('<title>Choose a new password', escape: false)
                ->assertSee('value="'.$notification->token.'"', escape: false)
                ->assertSee('value="'.$user->email.'"', escape: false);

            return true;
        });
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        $user = User::factory()->create();
        $token = Password::broker()->createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'a-brand-new-password',
            'password_confirmation' => 'a-brand-new-password',
        ])->assertRedirect(route('login'))->assertSessionHas('status');

        $this->assertTrue(Hash::check('a-brand-new-password', $user->fresh()->password));

        $this->followRedirects($this->get(route('login')))
            ->assertSee(__(Password::PASSWORD_RESET));
    }

    public function test_confirm_password_screen_renders_for_signed_in_customers(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('password.confirm'))
            ->assertOk()
            ->assertSee('<title>Confirm your password', escape: false);
    }
}
