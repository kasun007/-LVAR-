<?php

declare(strict_types=1);

use App\Http\Controllers\Storefront\BagController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\CollectionController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\OrderConfirmationController;
use App\Http\Controllers\Storefront\ProductIndexController;
use App\Http\Controllers\Storefront\ProductShowController;
use App\Http\Controllers\Storefront\SearchController;
use App\Http\Controllers\Storefront\WishlistController;
use App\Http\Controllers\Webhooks\PayHereController;
use Illuminate\Support\Facades\Route;

/*
| Storefront (DESIGN section 6).
|
| Routes still rendering `storefront/pending` are built in later phases;
| each exists now so every navigation link works (NAV-1).
*/

$pending = static fn (string $title): array => ['title' => $title];

Route::get('/', HomeController::class)->name('home');

Route::get('/clothing', ProductIndexController::class)->name('products.index');
Route::get('/new-arrivals', ProductIndexController::class)->name('products.new-arrivals');
Route::get('/products/{slug}', ProductShowController::class)->name('products.show');
Route::get('/search', SearchController::class)->middleware('throttle:60,1')->name('search');

Route::get('/collections', [CollectionController::class, 'index'])->name('collections.index');
Route::get('/collections/{slug}', [CollectionController::class, 'show'])->name('collections.show');

Route::get('/bag', [BagController::class, 'show'])->name('bag.show');
Route::post('/bag/items', [BagController::class, 'store'])->name('bag.items.store');
Route::patch('/bag/items/{item}', [BagController::class, 'update'])->whereNumber('item')->name('bag.items.update');
Route::delete('/bag/items/{item}', [BagController::class, 'destroy'])->whereNumber('item')->name('bag.items.destroy');

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');

Route::get('/orders/{number}/{token}', [OrderConfirmationController::class, 'show'])->name('orders.confirmation');
Route::post('/orders/{number}/{token}/retry', [OrderConfirmationController::class, 'retry'])->name('orders.retry');

Route::post('/webhooks/payhere', PayHereController::class)->name('payhere.notify');

Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
Route::put('/wishlist/{product}', [WishlistController::class, 'update'])->whereNumber('product')->name('wishlist.update');
Route::delete('/wishlist/{product}', [WishlistController::class, 'destroy'])->whereNumber('product')->name('wishlist.destroy');

// Phase 7: account.
Route::inertia('/account', 'storefront/pending', $pending('My account'))
    ->middleware('auth')
    ->name('account');

// Phase 8: content pages.
Route::inertia('/about', 'storefront/pending', $pending('About us'))->name('pages.about');
Route::inertia('/contact', 'storefront/pending', $pending('Contact us'))->name('pages.contact');
Route::inertia('/faq', 'storefront/pending', $pending('Questions and answers'))->name('pages.faq');
Route::inertia('/shipping-returns', 'storefront/pending', $pending('Shipping and returns'))->name('pages.shipping-returns');

require __DIR__.'/settings.php';
