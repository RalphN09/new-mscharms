<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_admin_adds_a_category_with_a_photo_and_it_goes_last(): void
    {
        Category::factory()->create(['name' => 'Rings', 'position' => 1]);

        $this->post(route('admin.categories.store'), [
            'name' => 'Anklets',
            'description' => 'Fine chains for the ankle.',
            'photo' => UploadedFile::fake()->image('anklet.jpg', 800, 1200),
        ])->assertRedirect(route('admin.categories.index'))->assertSessionHas('status', '“Anklets” was added.');

        $category = Category::query()->where('name', 'Anklets')->sole();
        $this->assertSame('anklets', $category->slug);
        $this->assertSame(2, $category->position);
        Storage::disk('public')->assertExists($category->image);

        $this->get(route('collections'))->assertSee('Anklets')->assertSee('/storage/'.$category->image, escape: false);
    }

    public function test_admin_renames_and_replaces_the_photo_keeping_the_link(): void
    {
        $this->post(route('admin.categories.store'), ['name' => 'Anklets', 'photo' => UploadedFile::fake()->image('one.jpg')]);
        $category = Category::query()->sole();
        $oldImage = $category->image;

        $this->get(route('admin.categories.edit', $category))->assertOk()->assertSee('Replace photo');

        $this->put(route('admin.categories.update', $category), ['name' => 'Ankle Chains', 'photo' => UploadedFile::fake()->image('two.jpg')])
            ->assertRedirect(route('admin.categories.index'));

        $category->refresh();
        $this->assertSame('Ankle Chains', $category->name);
        $this->assertSame('anklets', $category->slug);
        $this->assertNotSame($oldImage, $category->image);
        Storage::disk('public')->assertMissing($oldImage);

        $this->put(route('admin.categories.update', $category), ['name' => 'Ankle Chains', 'description' => 'Updated.']);
        $this->assertSame($category->image, $category->fresh()->image, 'Saving without a new photo keeps the current one.');
    }

    public function test_categories_move_up_and_down(): void
    {
        $rings = Category::factory()->create(['name' => 'Rings', 'position' => 1]);
        $necklaces = Category::factory()->create(['name' => 'Necklaces', 'position' => 2]);
        $earrings = Category::factory()->create(['name' => 'Earrings', 'position' => 3]);

        $this->patch(route('admin.categories.move', $earrings), ['direction' => 'up'])->assertRedirect(route('admin.categories.index'));
        $this->get(route('admin.categories.index'))->assertSeeInOrder(['Rings', 'Earrings', 'Necklaces']);

        $this->patch(route('admin.categories.move', $rings), ['direction' => 'down']);
        $this->assertSame([$earrings->id, $rings->id, $necklaces->id], Category::query()->orderBy('position')->pluck('id')->all());

        $this->patch(route('admin.categories.move', $necklaces), ['direction' => 'down']);
        $this->assertSame(3, $necklaces->fresh()->position, 'The last category cannot move further down.');
    }

    public function test_a_category_with_pieces_cannot_be_deleted(): void
    {
        $rings = Category::factory()->create(['name' => 'Rings']);
        Product::factory()->count(2)->for($rings)->create();
        $empty = Category::factory()->create(['name' => 'Brooches']);

        $this->from(route('admin.categories.index'))
            ->delete(route('admin.categories.destroy', $rings))
            ->assertSessionHasErrors(['category' => '“Rings” still has 2 pieces. Move them to another category or change them first.']);
        $this->assertModelExists($rings);

        $this->delete(route('admin.categories.destroy', $empty))->assertSessionHas('status', '“Brooches” was deleted.');
        $this->assertModelMissing($empty);
    }

    public function test_a_name_is_required(): void
    {
        $this->post(route('admin.categories.store'), ['name' => ''])->assertSessionHasErrors(['name' => 'Give the category a name.']);
        $this->assertSame(0, Category::query()->count());
    }
}
