<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DeliveryController as AdminDeliveryController;
use App\Http\Controllers\Admin\HomePageController as AdminHomePageController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\PromotionController as AdminPromotionController;
use App\Http\Controllers\Admin\SiteMessageController as AdminSiteMessageController;
use App\Http\Controllers\Admin\StockController as AdminStockController;
use App\Http\Controllers\Admin\TeamController as AdminTeamController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CollectionsController;
use App\Http\Controllers\FavouritesController;
use App\Http\Controllers\GiftsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewArrivalsController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/new-arrivals', NewArrivalsController::class)->name('new-arrivals');

Route::get('/collections', CollectionsController::class)->name('collections');

Route::get('/gifts', GiftsController::class)->name('gifts');

Route::get('/search', SearchController::class)->name('search');

Route::get('/categories/{category:slug}', CategoryController::class)->name('categories.show');

Route::get('/products/{product:slug}', ProductController::class)->name('products.show');

Route::get('/account', AccountController::class)->middleware('auth')->name('account');

Route::controller(CartController::class)->group(function (): void {
    Route::get('/cart', 'show')->name('cart.show');
    Route::post('/cart/items', 'store')->name('cart.items.store');
    Route::patch('/cart/items/{line}', 'update')->name('cart.items.update');
    Route::patch('/cart/items/{line}/gift', 'updateGift')->name('cart.items.gift.update');
    Route::delete('/cart/items/{line}', 'destroy')->name('cart.items.destroy');
    Route::post('/cart/promo', 'applyPromo')->middleware('throttle:10,1')->name('cart.promo.store');
    Route::delete('/cart/promo', 'removePromo')->name('cart.promo.destroy');
});

Route::controller(CheckoutController::class)->group(function (): void {
    Route::get('/checkout', 'show')->name('checkout.show');
    Route::post('/checkout', 'store')->middleware('throttle:10,1')->name('checkout.store');
    Route::get('/checkout/orders/{order:reference}', 'confirmation')->name('checkout.confirmation');
});

Route::controller(FavouritesController::class)->group(function (): void {
    Route::get('/favourites', 'index')->name('favourites.index');
    Route::post('/favourites/{product:slug}', 'store')->name('favourites.store');
    Route::delete('/favourites/{product:slug}', 'destroy')->name('favourites.destroy');
});

/*
 * Admin. Reached only by typing the address; never linked from the storefront.
 * `can:admin` (AppServiceProvider) answers 403 to guests and customers alike, so there is
 * deliberately no `auth` middleware. Form requests and actions check the same Gate again.
 */
Route::prefix('admin')->name('admin.')->middleware('can:admin')->group(function (): void {
    Route::get('/', fn () => to_route('admin.products.index'))->name('home');

    Route::resource('products', AdminProductController::class)->except(['show', 'destroy']);
    Route::patch('products/{product}/visibility', [AdminProductController::class, 'updateVisibility'])->name('products.visibility.update');

    Route::get('stock', [AdminStockController::class, 'index'])->name('stock.index');
    Route::patch('products/{product}/stock', [AdminStockController::class, 'update'])->name('products.stock.update');

    Route::resource('categories', AdminCategoryController::class)->except('show');
    Route::patch('categories/{category}/move', [AdminCategoryController::class, 'move'])->name('categories.move');

    Route::resource('promotions', AdminPromotionController::class)->except('show');
    Route::patch('promotions/{promotion}/activity', [AdminPromotionController::class, 'updateActivity'])->name('promotions.activity.update');

    Route::get('delivery', [AdminDeliveryController::class, 'index'])->name('delivery.index');
    Route::put('delivery', [AdminDeliveryController::class, 'update'])->name('delivery.update');

    Route::get('home-page', [AdminHomePageController::class, 'edit'])->name('home.edit');
    Route::put('home-page', [AdminHomePageController::class, 'update'])->name('home.update');
    Route::delete('home-page', [AdminHomePageController::class, 'reset'])->name('home.reset');

    Route::get('site-message', [AdminSiteMessageController::class, 'edit'])->name('site-message.edit');
    Route::put('site-message', [AdminSiteMessageController::class, 'update'])->name('site-message.update');

    Route::get('team', [AdminTeamController::class, 'index'])->name('team.index');
    Route::post('team', [AdminTeamController::class, 'store'])->name('team.store');
    Route::put('team/{user}', [AdminTeamController::class, 'update'])->name('team.update');
    Route::patch('team/{user}/demote', [AdminTeamController::class, 'demote'])->name('team.demote');
    Route::patch('team/{user}/transfer', [AdminTeamController::class, 'transfer'])->name('team.transfer');
    Route::delete('team/{user}', [AdminTeamController::class, 'destroy'])->name('team.destroy');

    Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::delete('orders/{order}', [AdminOrderController::class, 'destroy'])->name('orders.destroy');
    Route::patch('orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status.update');
});
