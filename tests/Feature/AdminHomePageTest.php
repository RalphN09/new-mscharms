<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Support\HomePage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminHomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    /**
     * The editor as it submits with nothing changed, plus overrides.
     *
     * @param  array<string, array<string, mixed>>  $sections  section → field overrides
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function form(array $sections = [], ?array $order = null, array $extra = []): array
    {
        $content = collect(HomePage::SECTIONS)
            ->map(fn (array $definition, string $key): array => [
                'visible' => '1',
                ...collect($definition['fields'])
                    ->reject(fn (array $field): bool => $field['type'] === 'photo')
                    ->map(fn (array $field, string $name): ?string => HomePage::DEFAULTS[$key][$name])
                    ->all(),
                ...($sections[$key] ?? []),
            ])
            ->all();

        return [
            'order' => $order ?? array_values(array_diff(array_keys(HomePage::SECTIONS), [HomePage::FIRST_SECTION])),
            'sections' => $content,
            ...$extra,
        ];
    }

    private function actingAsAdmin(): static
    {
        return $this->actingAs(User::factory()->admin()->create());
    }

    public function test_the_home_page_shows_the_designed_content_until_the_admin_edits_it(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['Light, held in gold', 'Jewelry with a quiet confidence', 'Our collections', 'New arrivals', 'Gifts they will keep forever', 'First access, quietly delivered'])
            ->assertSee('photo-1762505464529-1a37df13674f', escape: false)
            ->assertSee(url('/collections'), escape: false);
    }

    public function test_the_admin_sees_every_section_in_the_editor(): void
    {
        $this->actingAsAdmin()
            ->get(route('admin.home.edit'))
            ->assertOk()
            ->assertSeeInOrder(['Hero', 'Brand statement', 'Categories', 'Wide picture', 'New arrivals', 'Gifting', 'Newsletter'])
            ->assertSee('value="Light, held in gold"', escape: false);
    }

    public function test_edited_words_and_buttons_appear_on_the_home_page(): void
    {
        $this->actingAsAdmin()
            ->put(route('admin.home.update'), $this->form([
                'hero' => ['title' => 'Summer in silver', 'primary_label' => 'See the edit', 'primary_url' => '/new-arrivals', 'secondary_label' => null, 'secondary_url' => null],
                'newsletter' => ['button_label' => 'Join'],
            ]))
            ->assertRedirect(route('admin.home.edit'))
            ->assertSessionHasNoErrors();

        $this->get(route('home'))
            ->assertSee('Summer in silver')
            ->assertDontSee('Light, held in gold')
            ->assertSee('href="'.url('/new-arrivals').'" class="btn btn-inverse btn-lg">See the edit</a>', escape: false)
            ->assertDontSee('Shop new arrivals')
            ->assertSee('>Join</button>', escape: false);
    }

    public function test_text_is_escaped(): void
    {
        $this->actingAsAdmin()->put(route('admin.home.update'), $this->form(['hero' => ['title' => '<script>alert(1)</script>']]));

        $this->get(route('home'))
            ->assertDontSee('<script>alert(1)</script>', escape: false)
            ->assertSee('&lt;script&gt;', escape: false);
    }

    public function test_hidden_sections_are_not_shown_and_their_products_not_loaded(): void
    {
        $this->actingAsAdmin()->put(route('admin.home.update'), $this->form([
            'newsletter' => ['visible' => '0'],
            'new_arrivals' => ['visible' => '0'],
        ]));

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('First access, quietly delivered')
            ->assertDontSee('id="new-arrivals"', escape: false)
            ->assertViewHas('products', fn ($products): bool => $products->isEmpty())
            ->assertSee('Gifts they will keep forever');
    }

    public function test_sections_follow_the_chosen_order_with_the_hero_first(): void
    {
        $this->actingAsAdmin()
            ->put(route('admin.home.update'), $this->form(order: ['newsletter', 'gifting', 'statement', 'collections', 'editorial', 'new_arrivals']))
            ->assertSessionHasNoErrors();

        $this->get(route('home'))->assertSeeInOrder(['Light, held in gold', 'First access, quietly delivered', 'Gifts they will keep forever', 'Jewelry with a quiet confidence']);

        $this->get(route('admin.home.edit'))->assertSeeInOrder(['Hero', 'Newsletter', 'Gifting', 'Brand statement']);
    }

    public function test_a_tampered_order_is_refused(): void
    {
        $this->actingAsAdmin()
            ->put(route('admin.home.update'), $this->form(order: ['hero', 'newsletter', 'newsletter', 'statement', 'collections', 'editorial']))
            ->assertSessionHasErrors(['order.0', 'order.2']);
    }

    public function test_uploaded_photos_are_stored_and_replaced_ones_deleted(): void
    {
        $this->actingAsAdmin()->put(route('admin.home.update'), $this->form(extra: [
            'photos' => ['hero' => ['photo' => UploadedFile::fake()->image('hero.jpg', 400, 300), 'mobile_photo' => UploadedFile::fake()->image('tall.jpg', 400, 300)]],
        ]))->assertSessionHasNoErrors();

        $hero = app(HomePage::class)->all()[0];
        Storage::disk('public')->assertExists([$hero['photo'], $hero['mobile_photo']]);
        $this->assertStringStartsWith('uploads/home/', $hero['photo']);
        $this->assertStringEndsWith('.webp', $hero['photo']);

        $this->get(route('home'))
            ->assertSee(asset('storage/'.$hero['photo']), escape: false)
            ->assertSee('<source media="(max-width: 767px)" srcset="'.asset('storage/'.$hero['mobile_photo']).'"', escape: false);

        $this->put(route('admin.home.update'), $this->form(extra: [
            'photos' => ['hero' => ['photo' => UploadedFile::fake()->image('again.jpg', 400, 300)]],
            'remove_photos' => ['hero' => ['mobile_photo' => '1']],
        ]))->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing([$hero['photo'], $hero['mobile_photo']]);
        $this->assertNull(app(HomePage::class)->all()[0]['mobile_photo']);
    }

    public function test_required_photos_cannot_be_removed(): void
    {
        $this->actingAsAdmin()->put(route('admin.home.update'), $this->form(extra: [
            'remove_photos' => ['hero' => ['photo' => '1']],
        ]));

        $this->assertSame(HomePage::DEFAULTS['hero']['photo'], app(HomePage::class)->all()[0]['photo']);
    }

    public function test_unsafe_links_and_missing_titles_are_refused(): void
    {
        $this->actingAsAdmin()
            ->put(route('admin.home.update'), $this->form([
                'hero' => ['primary_url' => 'javascript:alert(1)', 'title' => ''],
                'gifting' => ['secondary_url' => '//evil.example'],
                'statement' => ['link_label' => 'Read more', 'link_url' => ''],
            ]))
            ->assertSessionHasErrors(['sections.hero.primary_url', 'sections.hero.title', 'sections.gifting.secondary_url', 'sections.statement.link_url']);

        $this->assertNull(Setting::valueOf(HomePage::SETTING_KEY));
    }

    public function test_full_addresses_and_anchors_are_accepted(): void
    {
        $this->actingAsAdmin()
            ->put(route('admin.home.update'), $this->form([
                'hero' => ['primary_url' => 'https://instagram.com/mscharms', 'secondary_url' => '#new-arrivals'],
            ]))
            ->assertSessionHasNoErrors();

        $this->get(route('home'))->assertSee('href="https://instagram.com/mscharms"', escape: false);
    }

    public function test_restoring_puts_the_original_page_back_and_deletes_uploads(): void
    {
        $this->actingAsAdmin()->put(route('admin.home.update'), $this->form(['hero' => ['title' => 'Changed']], extra: [
            'photos' => ['editorial' => ['photo' => UploadedFile::fake()->image('wide.jpg', 400, 300)]],
        ]));
        $upload = app(HomePage::class)->all()[3]['photo'];
        Storage::disk('public')->assertExists($upload);

        $this->delete(route('admin.home.reset'))->assertRedirect(route('admin.home.edit'));

        Storage::disk('public')->assertMissing($upload);
        $this->get(route('home'))->assertSee('Light, held in gold')->assertDontSee('Changed');
    }

    public function test_customers_cannot_edit_the_home_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('admin.home.update'), $this->form(['hero' => ['title' => 'Hacked']]))
            ->assertForbidden();

        $this->get(route('home'))->assertDontSee('Hacked');
    }
}
