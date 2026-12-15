<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

/**
 * Sample storefront catalog: 4 categories and 8 products.
 * Safe to run repeatedly; rows are matched on slug and updated in place. Stock, photos and
 * category pictures already in the database are left alone, so changes made in the admin survive a re-seed.
 * Images are Unsplash photo IDs (free Unsplash License).
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = collect([
            ['name' => 'Rings', 'slug' => 'rings', 'image' => '1611955167811-4711904bb9f8', 'position' => 1],
            ['name' => 'Necklaces', 'slug' => 'necklaces', 'image' => '1635767798638-3e25273a8236', 'position' => 2],
            ['name' => 'Earrings', 'slug' => 'earrings', 'image' => '1777999745582-781ebbd8c7b9', 'position' => 3],
            ['name' => 'Bracelets', 'slug' => 'bracelets', 'image' => '1708221235482-a6e2a807198f', 'position' => 4],
        ])->mapWithKeys(fn (array $category): array => [
            $category['slug'] => $this->upsert(Category::class, $category, keepOnUpdate: ['image', 'position']),
        ]);

        foreach ($this->products() as $product) {
            $this->upsert(
                Product::class,
                [...Arr::except($product, 'category'), 'category_id' => $categories[$product['category']]->id],
                keepOnUpdate: ['stock_quantity', 'images'],
            );
        }
    }

    /**
     * Create the row, or update an existing one (matched on slug) without touching $keepOnUpdate.
     *
     * @template TModel of Category|Product
     *
     * @param  class-string<TModel>  $model
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $keepOnUpdate
     * @return TModel
     */
    private function upsert(string $model, array $attributes, array $keepOnUpdate): Category|Product
    {
        $existing = $model::query()->where('slug', $attributes['slug'])->first();

        if ($existing === null) {
            return $model::create($attributes);
        }

        $existing->update(Arr::except($attributes, $keepOnUpdate));

        return $existing;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function products(): array
    {
        $fields = ['category', 'slug', 'sku', 'name', 'collection', 'price', 'compare_at_price', 'stock_quantity', 'published_at', 'images', 'summary', 'description', 'details', 'sizes'];

        $rows = [
            ['rings', 'aurelia-solitaire-ring', 'MC-RG-1042', 'Aurelia Solitaire Ring', 'Minuit', 345000, null, 12, now()->subDays(5),
                ['1598560917807-1bae44bd2be8', '1762505464446-c0760d740aee', '1762505464756-adda1bd2a343'],
                'An emerald-cut diamond held high on a slender pavé band.',
                'Aurelia sets a single emerald-cut diamond in four fine claws, lifting it so light can pass through the stone from every angle. The band is lined with hand-set pavé diamonds that stop just short of the palm for everyday comfort.',
                ['Metal' => '18k yellow gold', 'Centre stone' => '1.0 ct emerald-cut diamond, F colour, VS1', 'Pavé' => '0.18 ct round brilliant diamonds', 'Band width' => '1.8 mm'],
                ['5', '5.5', '6', '6.5', '7', '7.5', '8']],

            ['earrings', 'perla-drop-earrings', 'MC-ER-2210', 'Perla Drop Earrings', 'Perla', 89000, null, 2, now()->subDays(6),
                ['1682822749969-61a63203c501', '1590166223826-12dee1677420', '1623303179820-de8ec58b03dc'],
                'Freshwater pearls suspended from a polished gold stud.',
                'Each pair is matched by hand for lustre and shape, so the pearls catch the light in the same way. A small polished gold stud sits on the ear while the pearl moves freely beneath it.',
                ['Metal' => '18k yellow gold', 'Pearls' => '9–10 mm freshwater pearls', 'Drop length' => '18 mm', 'Fastening' => 'Butterfly back'],
                null],

            ['bracelets', 'riviera-tennis-bracelet', 'MC-BR-3307', 'Riviera Tennis Bracelet', 'Minuit', 420000, null, 9, now()->subMonths(2),
                ['1619119069152-a2b331eb392a', '1763029513623-37d488cb97b1', '1573408301185-9146fe634ad0'],
                'A continuous line of round diamonds that moves like water.',
                'Riviera links forty-eight round brilliant diamonds in individual settings, so the bracelet drapes softly around the wrist. A hidden box clasp with a safety catch keeps the line unbroken.',
                ['Metal' => '18k white gold', 'Diamonds' => '3.2 ct total, G colour, VS2', 'Length' => '17 cm', 'Clasp' => 'Box clasp with safety catch'],
                null],

            ['necklaces', 'lune-pearl-pendant', 'MC-NK-4118', 'Lune Pearl Pendant', 'Perla', 64000, 78000, 1, now()->subMonths(2)->subDay(),
                ['1786052337650-9e1c0dd01f5e', '1610694955371-d4a3e0ce4b52', '1611652022419-a9419f74343d'],
                'A single pearl cradled in an open gold drop.',
                'An organic gold frame holds one baroque pearl, so no two pendants are quite the same. It hangs from a fine cable chain with an extra ring to wear it shorter.',
                ['Metal' => '18k yellow gold', 'Pearl' => '8 mm baroque freshwater pearl', 'Chain' => '42–45 cm adjustable', 'Pendant height' => '22 mm'],
                null],

            ['rings', 'soleil-signet-ring', 'MC-RG-1180', 'Soleil Signet Ring', 'Soleil', 115000, null, 0, now()->subMonths(2)->subDays(2),
                ['1705326455036-0fab8ecba04d', '1599458349289-18f0ee82e6ed', '1784822041171-13e87aebc1bf'],
                'A weighty engraved signet in warm solid gold.',
                'Soleil is cast in solid gold and hand-engraved around the face, with a softly rounded shank that sits comfortably on the little finger or the index.',
                ['Metal' => '18k yellow gold', 'Face' => '14 × 12 mm, hand engraved', 'Weight' => 'Approx. 9 g', 'Engraving' => 'Reverse of the face can be personalised'],
                ['5', '6', '7', '8', '9', '10']],

            ['earrings', 'laurel-diamond-earrings', 'MC-ER-2290', 'Laurel Diamond Earrings', 'Minuit', 275000, null, 8, now()->subDays(10),
                ['1693212793204-bcea856c75fe', '1694062045776-f48d9b6de57e'],
                'Marquise diamonds arranged as a wreath of leaves.',
                'Laurel gathers marquise and round diamonds into an open wreath that frames the face. Each leaf is set individually so the earrings stay light enough to wear all evening.',
                ['Metal' => '18k white gold', 'Diamonds' => '2.4 ct total, marquise and round', 'Diameter' => '24 mm', 'Fastening' => 'Post with secure back'],
                null],

            ['earrings', 'halo-diamond-studs', 'MC-ER-2034', 'Halo Diamond Studs', 'Soleil', 139000, null, 3, now()->subMonths(2)->subDays(3),
                ['1787520309842-6a8e4b7cdd7f', '1531995811006-35cb42e1a022'],
                'Round diamonds ringed in a halo of gold-set pavé.',
                'A round brilliant centre stone surrounded by a halo of smaller diamonds makes each stud look larger than its size. Set in warm gold for a softer sparkle.',
                ['Metal' => '18k yellow gold', 'Diamonds' => '0.6 ct total', 'Diameter' => '7 mm', 'Fastening' => 'Screw back'],
                null],

            ['bracelets', 'maille-chain-bracelet', 'MC-BR-3150', 'Maille Chain Bracelet', 'Soleil', 98000, 115000, 15, now()->subMonths(2)->subDays(4),
                ['1602173574767-37ac01994b2a', '1633810543462-77c4a3b13f07'],
                'Bold oval links in polished solid gold.',
                'Maille takes the classic chain and enlarges it, with oval links polished inside and out so the bracelet feels as smooth as it looks. A concealed clasp keeps the line clean.',
                ['Metal' => '18k yellow gold', 'Link size' => '9 × 7 mm', 'Length' => '18 cm', 'Clasp' => 'Concealed push clasp'],
                null],
        ];

        return array_map(fn (array $row): array => array_combine($fields, $row), $rows);
    }
}
