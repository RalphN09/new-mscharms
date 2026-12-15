<?php

namespace Tests\Feature;

use App\Http\Controllers\FavouritesController;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class FavouritesTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_favourites_page_shows_a_friendly_message(): void
    {
        $this->get(route('favourites.index'))
            ->assertOk()
            ->assertViewIs('favourites.index')
            ->assertSee('<title>Your favourites', escape: false)
            ->assertSee('0 pieces saved')
            ->assertSee('No favourites yet')
            ->assertSee('aria-label="Favourites, 0 pieces"', escape: false);
    }

    public function test_saving_pieces_lists_them_newest_first(): void
    {
        $studs = Product::factory()->create(['name' => 'Halo Diamond Studs']);
        $pendant = Product::factory()->create(['name' => 'Lune Pearl Pendant']);

        $this->from(route('products.show', $studs))
            ->post(route('favourites.store', $studs))
            ->assertRedirect(route('products.show', $studs))
            ->assertSessionHas('status', 'Halo Diamond Studs was added to your favourites.');

        $this->post(route('favourites.store', $pendant));
        $this->post(route('favourites.store', $studs));

        $this->get(route('favourites.index'))
            ->assertOk()
            ->assertSee('2 pieces saved')
            ->assertSeeInOrder(['Halo Diamond Studs', 'Lune Pearl Pendant'])
            ->assertSee('aria-label="Favourites, 2 pieces"', escape: false);
    }

    public function test_removing_a_piece(): void
    {
        $studs = Product::factory()->create(['name' => 'Halo Diamond Studs']);
        $pendant = Product::factory()->create(['name' => 'Lune Pearl Pendant']);

        $this->post(route('favourites.store', $studs));
        $this->post(route('favourites.store', $pendant));

        $this->delete(route('favourites.destroy', $studs))
            ->assertSessionHas('status', 'Halo Diamond Studs was removed from your favourites.');

        $this->assertSame([$pendant->id], session(FavouritesController::SESSION_KEY));
        $this->get(route('favourites.index'))->assertDontSee('Halo Diamond Studs')->assertSee('Lune Pearl Pendant');
    }

    public function test_heart_button_requests_get_json(): void
    {
        $product = Product::factory()->create();

        $this->postJson(route('favourites.store', $product))
            ->assertOk()
            ->assertExactJson(['favourite' => true, 'count' => 1]);

        $this->deleteJson(route('favourites.destroy', $product))
            ->assertOk()
            ->assertExactJson(['favourite' => false, 'count' => 0]);
    }

    public function test_sold_out_pieces_can_be_saved_but_drafts_cannot(): void
    {
        $soldOut = Product::factory()->soldOut()->create(['name' => 'Soleil Signet Ring']);
        $draft = Product::factory()->draft()->create();

        $this->postJson(route('favourites.store', $soldOut))->assertOk();
        $this->postJson(route('favourites.store', $draft))->assertNotFound();
        $this->postJson('/favourites/does-not-exist')->assertNotFound();

        $this->get(route('favourites.index'))->assertSee('Soleil Signet Ring')->assertSee('Sold out');
    }

    public function test_unpublished_pieces_drop_off_the_list(): void
    {
        $kept = Product::factory()->create(['name' => 'Riviera Tennis Bracelet']);
        $unpublished = Product::factory()->create(['name' => 'Retired Pendant']);

        $this->post(route('favourites.store', $kept));
        $this->post(route('favourites.store', $unpublished));
        $unpublished->update(['published_at' => null]);

        $this->get(route('favourites.index'))
            ->assertSee('1 piece saved')
            ->assertDontSee('Retired Pendant')
            ->assertViewHas('products', fn (Collection $products): bool => $products->pluck('id')->all() === [$kept->id]);

        $this->assertSame([$kept->id], session(FavouritesController::SESSION_KEY));
    }

    public function test_list_keeps_only_the_newest_favourites(): void
    {
        $products = Product::factory()->count(3)->create();
        $this->withSession([FavouritesController::SESSION_KEY => range(1000, 1000 + FavouritesController::MAX_FAVOURITES - 1)]);

        $this->post(route('favourites.store', $products[0]));

        $saved = session(FavouritesController::SESSION_KEY);
        $this->assertCount(FavouritesController::MAX_FAVOURITES, $saved);
        $this->assertSame($products[0]->id, $saved[0]);
    }

    public function test_hearts_show_which_pieces_are_saved(): void
    {
        $saved = Product::factory()->create(['name' => 'Saved Ring']);
        $other = Product::factory()->create(['name' => 'Other Ring']);

        $this->post(route('favourites.store', $saved));

        $this->get(route('products.show', $saved))
            ->assertSee('form="add-to-bag"', escape: false)
            ->assertSeeInOrder(['action="'.route('favourites.store', $saved).'"', 'value="DELETE"', 'aria-pressed="true"'], escape: false);

        $this->get(route('products.show', $other))
            ->assertSeeInOrder(['action="'.route('favourites.store', $other).'"', 'value="POST"', 'aria-pressed="false"'], escape: false);
    }
}
