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
