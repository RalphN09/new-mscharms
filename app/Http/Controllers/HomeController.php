<?php

namespace App\Http\Controllers;

use App\Support\SampleCatalog;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(SampleCatalog $catalog): View
    {
        return view('home', [
            'collections' => $catalog->collections(),
            'products' => $catalog->products(),
            'categories' => $catalog->categories(),
        ]);
    }
}
