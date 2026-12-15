<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Low Stock Threshold
    |--------------------------------------------------------------------------
    |
    | Products with this many units or fewer (but more than zero) are shown
    | as "Only N left" on the storefront.
    |
    */

    'low_stock_threshold' => 3,

    /*
    |--------------------------------------------------------------------------
    | Price Ranges
    |--------------------------------------------------------------------------
    |
    | The price filters on the gifts and search pages, keyed by the `?price=`
    | value used in their URLs. Amounts are in cents: `min` is inclusive, `max` exclusive,
    | and null leaves that side of the range open.
    |
    */

    'price_ranges' => [
        'under-1000' => ['label' => 'Under $1,000', 'min' => null, 'max' => 100000],
        '1000-to-2500' => ['label' => '$1,000 to $2,500', 'min' => 100000, 'max' => 250000],
        '2500-and-over' => ['label' => '$2,500 and over', 'min' => 250000, 'max' => null],
    ],

    /*
    |--------------------------------------------------------------------------
    | Editorial Collections
    |--------------------------------------------------------------------------
    |
    | Collections are editorial content for now, not database records.
    | Products reference them by name through `products.collection`, and the
    | homepage counts published pieces per collection from the database.
    | Images are Unsplash photo IDs rendered by <x-storefront.image>.
    |
    */

    'collections' => [
        [
            'name' => 'Perla',
            'tagline' => 'Luminous pearls, quietly modern',
            'description' => 'Cultured pearls paired with polished gold: pieces that feel classic without feeling formal.',
            'image' => '1763628212781-7d52844cf358',
            'url' => '#',
        ],
        [
            'name' => 'Soleil',
            'tagline' => 'Warm gold made for every day',
            'description' => 'Solid 18k gold in soft, sculpted shapes, made to be stacked, layered and never taken off.',
            'image' => '1770721478216-3e5dbbe8dcc2',
            'url' => '#',
        ],
        [
            'name' => 'Minuit',
            'tagline' => 'Diamonds for after dark',
            'description' => 'Brilliant diamonds set close to catch every light, from candlelit dinners to the last dance.',
            'image' => '1758142634620-88bc83e5a4d0',
            'url' => '#',
        ],
    ],

];
