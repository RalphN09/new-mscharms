<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewArrivalsController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/new-arrivals', NewArrivalsController::class)->name('new-arrivals');

Route::get('/categories/{category:slug}', CategoryController::class)->name('categories.show');

Route::get('/products/{product:slug}', ProductController::class)->name('products.show');

Route::get('/account', AccountController::class)->middleware('auth')->name('account');

Route::controller(CartController::class)->group(function (): void {
    Route::get('/cart', 'show')->name('cart.show');
    Route::post('/cart/items', 'store')->name('cart.items.store');
    Route::patch('/cart/items/{line}', 'update')->name('cart.items.update');
    Route::delete('/cart/items/{line}', 'destroy')->name('cart.items.destroy');
});
