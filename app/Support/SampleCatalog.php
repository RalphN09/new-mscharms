<?php

namespace App\Support;

use App\Enums\StockStatus;

/**
 * Static sample catalog used by the storefront until products, collections
 * and categories exist as Eloquent models. Images are Unsplash photo IDs
 * (free Unsplash License), rendered by <x-storefront.image>.
 *
 * @phpstan-type Product array{
 *     slug: string,
 *     sku: string,
 *     name: string,
 *     collection: string,
 *     category: string,
 *     price: int,
 *     compare_at_price: ?int,
 *     badge: ?string,
 *     stock: StockStatus,
 *     stock_quantity: ?int,
 *     images: non-empty-list<string>,
 *     summary: string,
 *     description: string,
 *     details: array<string, string>,
 *     sizes: ?list<string>,
 *     url: string,
 * }
 * @phpstan-type Collection array{name: string, tagline: string, description: string, pieces: int, image: string, url: string}
 * @phpstan-type Category array{name: string, image: string, url: string}
 */
class SampleCatalog
{
    /**
     * @return list<Collection>
     */
    public function collections(): array
    {
        return [
            [
                'name' => 'Perla',
                'tagline' => 'Luminous pearls, quietly modern',
                'description' => 'Cultured pearls paired with polished gold: pieces that feel classic without feeling formal.',
                'pieces' => 18,
                'image' => '1763628212781-7d52844cf358',
                'url' => '#',
            ],
            [
                'name' => 'Soleil',
                'tagline' => 'Warm gold made for every day',
                'description' => 'Solid 18k gold in soft, sculpted shapes, made to be stacked, layered and never taken off.',
                'pieces' => 24,
                'image' => '1770721478216-3e5dbbe8dcc2',
                'url' => '#',
            ],
            [
                'name' => 'Minuit',
                'tagline' => 'Diamonds for after dark',
                'description' => 'Brilliant diamonds set close to catch every light, from candlelit dinners to the last dance.',
                'pieces' => 12,
                'image' => '1758142634620-88bc83e5a4d0',
                'url' => '#',
            ],
        ];
    }

    /**
     * @return Collection|null
     */
    public function findCollection(string $name): ?array
    {
        return collect($this->collections())->firstWhere('name', $name);
    }

    /**
     * @return list<Category>
     */
    public function categories(): array
    {
        return [
            ['name' => 'Rings', 'image' => '1611955167811-4711904bb9f8', 'url' => '#'],
            ['name' => 'Necklaces', 'image' => '1635767798638-3e25273a8236', 'url' => '#'],
            ['name' => 'Earrings', 'image' => '1777999745582-781ebbd8c7b9', 'url' => '#'],
            ['name' => 'Bracelets', 'image' => '1708221235482-a6e2a807198f', 'url' => '#'],
        ];
    }

    /**
     * @return Category|null
     */
    public function findCategory(string $name): ?array
    {
        return collect($this->categories())->firstWhere('name', $name);
    }

    /**
     * @return list<Product>
     */
    public function products(): array
    {
        return array_map($this->withUrl(...), [
            [
                'slug' => 'aurelia-solitaire-ring',
                'sku' => 'MC-RG-1042',
                'name' => 'Aurelia Solitaire Ring',
                'collection' => 'Minuit',
                'category' => 'Rings',
                'price' => 3450,
                'compare_at_price' => null,
                'badge' => 'New',
                'stock' => StockStatus::InStock,
                'stock_quantity' => null,
                'images' => ['1598560917807-1bae44bd2be8', '1762505464446-c0760d740aee', '1762505464756-adda1bd2a343'],
                'summary' => 'An emerald-cut diamond held high on a slender pavé band.',
                'description' => 'Aurelia sets a single emerald-cut diamond in four fine claws, lifting it so light can pass through the stone from every angle. The band is lined with hand-set pavé diamonds that stop just short of the palm for everyday comfort.',
                'details' => [
                    'Metal' => '18k yellow gold',
                    'Centre stone' => '1.0 ct emerald-cut diamond, F colour, VS1',
                    'Pavé' => '0.18 ct round brilliant diamonds',
                    'Band width' => '1.8 mm',
                ],
                'sizes' => ['5', '5.5', '6', '6.5', '7', '7.5', '8'],
            ],
            [
                'slug' => 'perla-drop-earrings',
                'sku' => 'MC-ER-2210',
                'name' => 'Perla Drop Earrings',
                'collection' => 'Perla',
                'category' => 'Earrings',
                'price' => 890,
                'compare_at_price' => null,
                'badge' => 'New',
                'stock' => StockStatus::LowStock,
                'stock_quantity' => 2,
                'images' => ['1682822749969-61a63203c501', '1590166223826-12dee1677420', '1623303179820-de8ec58b03dc'],
                'summary' => 'Freshwater pearls suspended from a polished gold stud.',
                'description' => 'Each pair is matched by hand for lustre and shape, so the pearls catch the light in the same way. A small polished gold stud sits on the ear while the pearl moves freely beneath it.',
                'details' => [
                    'Metal' => '18k yellow gold',
                    'Pearls' => '9–10 mm freshwater pearls',
                    'Drop length' => '18 mm',
                    'Fastening' => 'Butterfly back',
                ],
                'sizes' => null,
            ],
            [
                'slug' => 'riviera-tennis-bracelet',
                'sku' => 'MC-BR-3307',
                'name' => 'Riviera Tennis Bracelet',
                'collection' => 'Minuit',
                'category' => 'Bracelets',
                'price' => 4200,
                'compare_at_price' => null,
                'badge' => null,
                'stock' => StockStatus::InStock,
                'stock_quantity' => null,
                'images' => ['1619119069152-a2b331eb392a', '1763029513623-37d488cb97b1', '1573408301185-9146fe634ad0'],
                'summary' => 'A continuous line of round diamonds that moves like water.',
                'description' => 'Riviera links forty-eight round brilliant diamonds in individual settings, so the bracelet drapes softly around the wrist. A hidden box clasp with a safety catch keeps the line unbroken.',
                'details' => [
                    'Metal' => '18k white gold',
                    'Diamonds' => '3.2 ct total, G colour, VS2',
                    'Length' => '17 cm',
                    'Clasp' => 'Box clasp with safety catch',
                ],
                'sizes' => null,
            ],
            [
                'slug' => 'lune-pearl-pendant',
                'sku' => 'MC-NK-4118',
                'name' => 'Lune Pearl Pendant',
                'collection' => 'Perla',
                'category' => 'Necklaces',
                'price' => 640,
                'compare_at_price' => 780,
                'badge' => 'Sale',
                'stock' => StockStatus::LowStock,
                'stock_quantity' => 1,
                'images' => ['1786052337650-9e1c0dd01f5e', '1610694955371-d4a3e0ce4b52', '1611652022419-a9419f74343d'],
                'summary' => 'A single pearl cradled in an open gold drop.',
                'description' => 'An organic gold frame holds one baroque pearl, so no two pendants are quite the same. It hangs from a fine cable chain with an extra ring to wear it shorter.',
                'details' => [
                    'Metal' => '18k yellow gold',
                    'Pearl' => '8 mm baroque freshwater pearl',
                    'Chain' => '42–45 cm adjustable',
                    'Pendant height' => '22 mm',
                ],
                'sizes' => null,
            ],
            [
                'slug' => 'soleil-signet-ring',
                'sku' => 'MC-RG-1180',
                'name' => 'Soleil Signet Ring',
                'collection' => 'Soleil',
                'category' => 'Rings',
                'price' => 1150,
                'compare_at_price' => null,
                'badge' => null,
                'stock' => StockStatus::OutOfStock,
                'stock_quantity' => 0,
                'images' => ['1705326455036-0fab8ecba04d', '1599458349289-18f0ee82e6ed', '1784822041171-13e87aebc1bf'],
                'summary' => 'A weighty engraved signet in warm solid gold.',
                'description' => 'Soleil is cast in solid gold and hand-engraved around the face, with a softly rounded shank that sits comfortably on the little finger or the index.',
                'details' => [
                    'Metal' => '18k yellow gold',
                    'Face' => '14 × 12 mm, hand engraved',
                    'Weight' => 'Approx. 9 g',
                    'Engraving' => 'Reverse of the face can be personalised',
                ],
                'sizes' => ['5', '6', '7', '8', '9', '10'],
            ],
            [
                'slug' => 'laurel-diamond-earrings',
                'sku' => 'MC-ER-2290',
                'name' => 'Laurel Diamond Earrings',
                'collection' => 'Minuit',
                'category' => 'Earrings',
                'price' => 2750,
                'compare_at_price' => null,
                'badge' => 'New',
                'stock' => StockStatus::InStock,
                'stock_quantity' => null,
                'images' => ['1693212793204-bcea856c75fe', '1694062045776-f48d9b6de57e'],
                'summary' => 'Marquise diamonds arranged as a wreath of leaves.',
                'description' => 'Laurel gathers marquise and round diamonds into an open wreath that frames the face. Each leaf is set individually so the earrings stay light enough to wear all evening.',
                'details' => [
                    'Metal' => '18k white gold',
                    'Diamonds' => '2.4 ct total, marquise and round',
                    'Diameter' => '24 mm',
                    'Fastening' => 'Post with secure back',
                ],
                'sizes' => null,
            ],
            [
                'slug' => 'halo-diamond-studs',
                'sku' => 'MC-ER-2034',
                'name' => 'Halo Diamond Studs',
                'collection' => 'Soleil',
                'category' => 'Earrings',
                'price' => 1390,
                'compare_at_price' => null,
                'badge' => null,
                'stock' => StockStatus::LowStock,
                'stock_quantity' => 3,
                'images' => ['1787520309842-6a8e4b7cdd7f', '1531995811006-35cb42e1a022'],
                'summary' => 'Round diamonds ringed in a halo of gold-set pavé.',
                'description' => 'A round brilliant centre stone surrounded by a halo of smaller diamonds makes each stud look larger than its size. Set in warm gold for a softer sparkle.',
                'details' => [
                    'Metal' => '18k yellow gold',
                    'Diamonds' => '0.6 ct total',
                    'Diameter' => '7 mm',
                    'Fastening' => 'Screw back',
                ],
                'sizes' => null,
            ],
            [
                'slug' => 'maille-chain-bracelet',
                'sku' => 'MC-BR-3150',
                'name' => 'Maille Chain Bracelet',
                'collection' => 'Soleil',
                'category' => 'Bracelets',
                'price' => 980,
                'compare_at_price' => 1150,
                'badge' => 'Sale',
                'stock' => StockStatus::InStock,
                'stock_quantity' => null,
                'images' => ['1602173574767-37ac01994b2a', '1633810543462-77c4a3b13f07'],
                'summary' => 'Bold oval links in polished solid gold.',
                'description' => 'Maille takes the classic chain and enlarges it, with oval links polished inside and out so the bracelet feels as smooth as it looks. A concealed clasp keeps the line clean.',
                'details' => [
                    'Metal' => '18k yellow gold',
                    'Link size' => '9 × 7 mm',
                    'Length' => '18 cm',
                    'Clasp' => 'Concealed push clasp',
                ],
                'sizes' => null,
            ],
        ]);
    }

    /**
     * @return Product|null
     */
    public function findProduct(string $slug): ?array
    {
        return collect($this->products())->firstWhere('slug', $slug);
    }

    /**
     * Products from the same category first, then the same collection.
     *
     * @param  Product  $product
     * @return list<Product>
     */
    public function relatedTo(array $product, int $limit = 4): array
    {
        return collect($this->products())
            ->reject(fn (array $candidate): bool => $candidate['slug'] === $product['slug'])
            ->sortBy(fn (array $candidate): int => match (true) {
                $candidate['category'] === $product['category'] => 0,
                $candidate['collection'] === $product['collection'] => 1,
                default => 2,
            })
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $product
     * @return Product
     */
    private function withUrl(array $product): array
    {
        return [...$product, 'url' => route('products.show', $product['slug'])];
    }
}
