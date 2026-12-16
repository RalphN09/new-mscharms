<?php

namespace Tests\Feature;

use App\Listeners\IssueWelcomeCode;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\User;
use App\Support\AnnouncementBar;
use App\Support\SiteMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteMessageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The "Pop-up & banner" form with a switched-on pop-up, plus overrides.
     *
     * @param  array<string, mixed>  $popup
     * @param  array<string, mixed>  $bar
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function form(array $popup = [], array $bar = [], array $extra = []): array
    {
        return [
            'bar' => ['enabled' => '1', 'text' => 'Free delivery in Beirut this week', 'link_label' => null, 'link_url' => null, ...$bar],
            'popup' => [
                'enabled' => '1',
                'title' => 'Closed for the holidays',
                'message' => "Orders placed now ship on January 2.\nThank you!",
                'button_label' => null,
                'button_url' => null,
                'frequency' => 'once',
                'where' => 'everywhere',
                'starts_at' => null,
                'ends_at' => null,
                ...$popup,
            ],
            ...$extra,
        ];
    }

    private function save(array $form): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.site-message.update'), $form)
            ->assertRedirect(route('admin.site-message.edit'))
            ->assertSessionHasNoErrors();

        auth()->logout();
    }

    public function test_the_admin_page_opens_with_the_defaults(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.site-message.edit'))
            ->assertOk()
            ->assertSee('Once per visitor')
            ->assertSee('Cash on delivery anywhere in Lebanon');
    }

    public function test_nothing_pops_up_until_the_admin_switches_it_on(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('data-site-message', escape: false);
    }

    public function test_a_switched_on_message_shows_with_its_frequency_and_version(): void
    {
        $this->save($this->form(['frequency' => 'session', 'button_label' => 'See what’s new', 'button_url' => '/new-arrivals']));

        $this->get(route('home'))
            ->assertSee('data-site-message', escape: false)
            ->assertSee('data-frequency="session"', escape: false)
            ->assertSee('data-version="1"', escape: false)
            ->assertSee('Closed for the holidays')
            ->assertSee('Orders placed now ship on January 2.')
            ->assertSee('href="'.url('/new-arrivals').'"', escape: false);
    }

    public function test_the_version_goes_up_only_when_the_message_changes(): void
    {
        $this->save($this->form());
        $this->save($this->form(bar: ['text' => 'Another banner']));
        $this->assertSame(1, app(SiteMessage::class)->all()['version']);

        $this->save($this->form(['title' => 'Open again']));
        $this->assertSame(2, app(SiteMessage::class)->all()['version']);
    }

    public function test_switched_off_messages_are_kept_but_not_shown(): void
    {
        $this->save($this->form(['enabled' => '0']));

        $this->get(route('home'))->assertDontSee('data-site-message', escape: false);
        $this->assertSame('Closed for the holidays', app(SiteMessage::class)->all()['title']);
    }

    public function test_the_schedule_is_respected(): void
    {
        $this->save($this->form(['starts_at' => now()->addDay()->format('Y-m-d\TH:i')]));
        $this->get(route('home'))->assertDontSee('data-site-message', escape: false);

        $this->save($this->form(['starts_at' => now()->subDays(3)->format('Y-m-d\TH:i'), 'ends_at' => now()->subDay()->format('Y-m-d\TH:i')]));
        $this->get(route('home'))->assertDontSee('data-site-message', escape: false);

        $this->save($this->form(['starts_at' => now()->subDay()->format('Y-m-d\TH:i'), 'ends_at' => now()->addDay()->format('Y-m-d\TH:i')]));
        $this->get(route('home'))->assertSee('data-site-message', escape: false);
    }

    public function test_a_home_only_message_stays_off_other_pages(): void
    {
        $product = Product::factory()->create();
        $this->save($this->form(['where' => 'home']));

        $this->get(route('home'))->assertSee('data-site-message', escape: false);
        $this->get(route('products.show', $product))->assertOk()->assertDontSee('data-site-message', escape: false);
    }

    public function test_a_whole_site_message_shows_on_other_pages(): void
    {
        $product = Product::factory()->create();
        $this->save($this->form());

        $this->get(route('products.show', $product))->assertSee('data-site-message', escape: false);
    }

    public function test_the_welcome_code_comes_before_the_message(): void
    {
        $this->save($this->form());

        $this->withSession([IssueWelcomeCode::FLASH_KEY => 'WELCOME-ABC'])
            ->get(route('home'))
            ->assertDontSee('data-site-message', escape: false);
    }

    public function test_promotion_pop_ups_are_still_rendered_for_pages_where_the_message_is_already_seen(): void
    {
        Promotion::factory()->popup()->percentage(20)->create(['code' => 'LOUD20']);
        $this->save($this->form());

        $this->get(route('home'))
            ->assertSee('data-site-message', escape: false)
            ->assertSee('data-promo-popup', escape: false);
    }

    public function test_the_picture_can_be_uploaded_and_removed(): void
    {
        Storage::fake('public');

        $this->save($this->form(extra: ['popup_image' => UploadedFile::fake()->image('holiday.jpg', 400, 300)]));
        $image = app(SiteMessage::class)->all()['image'];
        Storage::disk('public')->assertExists($image);
        $this->get(route('home'))->assertSee(asset('storage/'.$image), escape: false);

        $this->save($this->form(extra: ['remove_popup_image' => '1']));
        Storage::disk('public')->assertMissing($image);
        $this->assertNull(app(SiteMessage::class)->all()['image']);
    }

    public function test_invalid_forms_are_refused(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.site-message.update'), $this->form(
                ['title' => '', 'frequency' => 'hourly', 'button_label' => 'Go', 'button_url' => 'javascript:alert(1)', 'starts_at' => '2027-01-02T10:00', 'ends_at' => '2027-01-01T10:00'],
                ['text' => ''],
            ))
            ->assertSessionHasErrors(['popup.title', 'popup.frequency', 'popup.button_url', 'popup.ends_at', 'bar.text']);
    }

    public function test_customers_cannot_change_the_message(): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('admin.site-message.update'), $this->form())
            ->assertForbidden();

        $this->assertFalse(app(SiteMessage::class)->all()['enabled']);
    }

    public function test_the_announcement_bar_shows_its_text_and_link_and_can_be_switched_off(): void
    {
        $this->get(route('home'))->assertSee(AnnouncementBar::DEFAULTS['text']);

        $this->save($this->form(bar: ['text' => 'Free delivery in Beirut this week', 'link_label' => 'Shop', 'link_url' => '/collections']));
        $this->get(route('home'))
            ->assertSee('Free delivery in Beirut this week')
            ->assertSee('href="'.url('/collections').'" class="ml-2', escape: false);

        $this->save($this->form(bar: ['enabled' => '0', 'text' => '']));
        $this->get(route('home'))->assertDontSee('data-announcement-bar', escape: false);
    }
}
