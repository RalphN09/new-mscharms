<?php

namespace Tests\Feature;

use App\Enums\Governorate;
use App\Models\DeliveryZone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    /**
     * The form as the page submits it, with every governorate filled in.
     *
     * @param  array<string, array<string, mixed>>  $overrides  keyed by governorate
     * @return array<string, mixed>
     */
    private function form(array $overrides = []): array
    {
        return ['gift_wrap_enabled' => '1', 'gift_wrap_fee' => '0', 'zones' => collect(Governorate::cases())
            ->mapWithKeys(fn (Governorate $governorate): array => [$governorate->value => [
                'fee' => '5',
                'free_over' => '',
                'estimate' => '2–4 business days',
                'is_active' => '1',
                ...($overrides[$governorate->value] ?? []),
            ]])
            ->all()];
    }

    public function test_every_governorate_starts_with_a_fee(): void
    {
        $this->assertSame(9, DeliveryZone::query()->count());

        $this->get(route('admin.delivery.index'))
            ->assertOk()
            ->assertSeeInOrder(['Beirut', 'Mount Lebanon', 'Keserwan-Jbeil', 'North', 'Akkar', 'Beqaa', 'Baalbek-Hermel', 'South', 'Nabatieh'])
            ->assertSee('value="3"', escape: false);
    }

    public function test_admin_changes_fees_thresholds_and_where_the_store_delivers(): void
    {
        $this->put(route('admin.delivery.update'), $this->form([
            'beirut' => ['fee' => '2.50', 'free_over' => '1,000', 'estimate' => 'Same day'],
            'akkar' => ['is_active' => '0'],
        ]))->assertRedirect(route('admin.delivery.index'))->assertSessionHas('status');

        $beirut = DeliveryZone::query()->where('governorate', 'beirut')->sole();
        $this->assertSame(250, $beirut->fee);
        $this->assertSame(100000, $beirut->free_over);
        $this->assertSame('Same day', $beirut->estimate);
        $this->assertFalse(DeliveryZone::query()->where('governorate', 'akkar')->sole()->is_active);
        $this->assertNull(DeliveryZone::query()->where('governorate', 'north')->sole()->free_over);
    }

    public function test_invalid_fees_and_switching_everything_off_are_refused(): void
    {
        $this->put(route('admin.delivery.update'), $this->form(['beirut' => ['fee' => 'cheap']]))
            ->assertSessionHasErrors(['zones.beirut.fee' => 'Enter the fee for Beirut in dollars, e.g. 3 or 4.50.']);

        $everythingOff = collect(Governorate::cases())->mapWithKeys(fn (Governorate $governorate): array => [$governorate->value => ['is_active' => '0']])->all();
        $this->put(route('admin.delivery.update'), $this->form($everythingOff))->assertSessionHasErrors('page');

        $this->assertSame(300, DeliveryZone::query()->where('governorate', 'beirut')->sole()->fee);
    }
}
