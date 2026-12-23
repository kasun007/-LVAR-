<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
| Storefront (DESIGN section 6).
|
| Phase 0 registers every address the navigation and footer link to, so
| each link works on every page (NAV-1). Until its phase replaces it, a
| route renders `storefront/pending` with the page's title.
*/

$pending = static fn (string $title): array => ['title' => $title];

Route::inertia('/', 'storefront/pending', $pending('The art of everyday elegance'))->name('home');

// Phase 4: catalogue.
Route::inertia('/clothing', 'storefront/pending', $pending('Clothing'))->name('products.index');
Route::inertia('/new-arrivals', 'storefront/pending', $pending('New arrivals'))->name('products.new-arrivals');
Route::inertia('/collections', 'storefront/pending', $pending('Collections'))->name('collections.index');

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
