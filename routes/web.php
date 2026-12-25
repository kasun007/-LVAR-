<?php

declare(strict_types=1);

use App\Http\Controllers\Storefront\CollectionController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\ProductIndexController;
use App\Http\Controllers\Storefront\ProductShowController;
use App\Http\Controllers\Storefront\SearchController;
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

// Phase 5: wishlist.
Route::inertia('/wishlist', 'storefront/pending', $pending('Wishlist'))->name('wishlist.index');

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
