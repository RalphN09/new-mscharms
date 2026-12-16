<?php

namespace Tests\Feature;

use App\Actions\Admin\DeleteCategory;
use App\Actions\Admin\UpdateStock;
use App\Enums\StockChange;
use App\Enums\UserRole;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\OrderController;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Routing\Route;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Every registered admin route, so a newly added one is covered automatically.
     *
     * @return Collection<int, Route>
     */
    private function adminRoutes(): Collection
    {
        return collect(RouteFacade::getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => str_starts_with((string) $route->getName(), 'admin.'))
            ->values();
    }

    /**
     * @return list<array{string, string}> [method, url]
     */
    private function adminRequests(): array
    {
        $bindings = [
            'product' => Product::factory()->create()->id,
            'category' => Category::factory()->create()->id,
            'order' => Order::factory()->create()->id,
            'promotion' => Promotion::factory()->create()->id,
            'user' => User::factory()->admin()->create()->id,
        ];

        return $this->adminRoutes()
            ->map(fn (Route $route): array => [
                collect($route->methods())->reject(fn (string $method): bool => $method === 'HEAD')->first(),
                route($route->getName(), array_intersect_key($bindings, array_flip($route->parameterNames()))),
            ])
            ->all();
    }

    public function test_the_admin_area_has_routes_and_all_of_them_require_the_admin_gate(): void
    {
        $routes = $this->adminRoutes();

        $this->assertGreaterThanOrEqual(15, $routes->count());

        foreach ($routes as $route) {
            $this->assertContains('can:admin', $route->gatherMiddleware(), "{$route->getName()} is missing the can:admin middleware.");
            $this->assertNotContains('auth', $route->gatherMiddleware(), "{$route->getName()} would redirect guests instead of refusing them.");
        }
    }

    public function test_every_admin_controller_enforces_the_gate_itself(): void
    {
        $controllers = collect(glob(app_path('Http/Controllers/Admin/*Controller.php')))
            ->map(fn (string $path): string => 'App\\Http\\Controllers\\Admin\\'.basename($path, '.php'))
            ->reject(fn (string $class): bool => $class === AdminController::class);

        $this->assertNotEmpty($controllers);

        foreach ($controllers as $class) {
            $this->assertTrue(is_subclass_of($class, AdminController::class), "{$class} must extend AdminController.");
        }

        $this->assertEquals([new Middleware('can:admin')], AdminController::middleware());
    }

    public function test_an_admin_page_stays_protected_even_if_routed_outside_the_admin_group(): void
    {
        RouteFacade::get('/stray-orders', [OrderController::class, 'index'])->middleware('web');

        $this->get('/stray-orders')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/stray-orders')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/stray-orders')->assertOk();
    }

    public function test_guests_get_403_on_every_admin_route(): void
    {
        foreach ($this->adminRequests() as [$method, $url]) {
            $this->call($method, $url)->assertForbidden();
        }
    }

    public function test_customers_get_403_on_every_admin_route(): void
    {
        $requests = $this->adminRequests();
        $this->actingAs(User::factory()->create());

        foreach ($requests as [$method, $url]) {
            $this->call($method, $url)->assertForbidden();
        }
    }

    public function test_the_main_admin_is_let_through_on_every_admin_route(): void
    {
        $requests = $this->adminRequests();
        $this->actingAs(User::factory()->owner()->create());

        foreach ($requests as [$method, $url]) {
            $status = $this->call($method, $url)->status();
            $this->assertNotSame(403, $status, "{$method} {$url} refused the admin.");
            $this->assertLessThan(500, $status, "{$method} {$url} failed for the admin.");
        }
    }

    public function test_actions_refuse_anyone_but_the_admin_even_when_called_directly(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $this->actingAs(User::factory()->create());

        $this->assertThrows(fn () => app(UpdateStock::class)->handle($product, StockChange::Set, 0, 5), AuthorizationException::class);
        $this->assertThrows(fn () => app(DeleteCategory::class)->handle(Category::factory()->create()), AuthorizationException::class);
        $this->assertSame(5, $product->fresh()->stock_quantity);
    }

    public function test_the_role_cannot_be_set_through_registration_or_profile_updates(): void
    {
        User::factory()->owner()->create();

        $this->post(route('register.store'), [
            'name' => 'Mallory',
            'email' => 'mallory@example.com',
            'password' => 'a-Strong-passw0rd!',
            'password_confirmation' => 'a-Strong-passw0rd!',
            'role' => 'admin',
        ]);

        $user = User::query()->where('email', 'mallory@example.com')->sole();
        $this->assertSame(UserRole::Customer, $user->role);

        $this->put(route('user-profile-information.update'), ['name' => 'Mallory', 'email' => 'mallory@example.com', 'role' => 'admin']);

        $this->assertSame(UserRole::Customer, $user->fresh()->role);
        $this->get(route('admin.products.index'))->assertForbidden();
    }

    public function test_make_owner_command_hands_over_the_main_admin_role(): void
    {
        $owner = User::factory()->owner()->create();
        $user = User::factory()->create(['email' => 'new-owner@example.com']);

        $this->artisan('app:make-owner', ['email' => 'NEW-OWNER@example.com'])->assertSuccessful();

        $this->assertSame(UserRole::Owner, $user->fresh()->role);
        $this->assertSame(UserRole::Admin, $owner->fresh()->role);
        $this->assertSame(1, User::query()->where('role', UserRole::Owner)->count());

        $this->artisan('app:make-owner', ['email' => 'nobody@example.com'])->assertFailed();
    }

    public function test_the_storefront_never_links_to_the_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();

        foreach ([route('home'), route('products.show', $product), route('account'), route('cart.show')] as $url) {
            $this->actingAs($admin)->get($url)->assertOk()->assertDontSee('/admin', escape: false);
        }
    }

    public function test_admins_do_not_receive_welcome_codes(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'owner@example.com']);
        Promotion::factory()->welcome()->create(['created_at' => now()->subYear()]);

        $this->post(route('login.store'), ['email' => 'owner@example.com', 'password' => 'password']);

        $this->assertSame(0, $admin->promotionCodes()->count());
    }
}
