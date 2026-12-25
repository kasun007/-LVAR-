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
*/

Route::get('/', HomeController::class)->name('home');
Route::get('/sitemap.xml', App\Http\Controllers\Storefront\SitemapController::class)->name('sitemap');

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

Route::middleware('auth')->group(function (): void {
    Route::get('/account', [App\Http\Controllers\Storefront\AccountController::class, 'index'])->name('account');
    Route::put('/account', [App\Http\Controllers\Storefront\AccountController::class, 'update'])->name('account.update');
    Route::get('/account/orders/{number}', [App\Http\Controllers\Storefront\AccountController::class, 'show'])->name('account.orders.show');
});

Route::get('/about', [App\Http\Controllers\Storefront\PageController::class, 'show'])->defaults('slug', 'about')->name('pages.about');
Route::get('/faq', [App\Http\Controllers\Storefront\PageController::class, 'show'])->defaults('slug', 'faq')->name('pages.faq');
Route::get('/shipping-returns', [App\Http\Controllers\Storefront\PageController::class, 'show'])->defaults('slug', 'shipping-returns')->name('pages.shipping-returns');
Route::get('/contact', [App\Http\Controllers\Storefront\PageController::class, 'contact'])->name('pages.contact');
Route::post('/contact', [App\Http\Controllers\Storefront\PageController::class, 'sendMessage'])->middleware('throttle:3,1')->name('pages.contact.send');

require __DIR__.'/settings.php';

/*
| Admin (DESIGN section 6). Every route needs a signed-in admin with
| two-factor sign-in (EnsureAdmin) and passes a policy check (ADM-11).
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function (): void {
    Route::get('/', App\Http\Controllers\Admin\OverviewController::class)->name('overview');

    Route::get('/products', [App\Http\Controllers\Admin\ProductController::class, 'index'])->name('products.index');
    Route::get('/products/create', [App\Http\Controllers\Admin\ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [App\Http\Controllers\Admin\ProductController::class, 'store'])->name('products.store');
    Route::get('/products/{product}', [App\Http\Controllers\Admin\ProductController::class, 'edit'])->whereNumber('product')->name('products.edit');
    Route::put('/products/{product}', [App\Http\Controllers\Admin\ProductController::class, 'update'])->whereNumber('product')->name('products.update');
    Route::delete('/products/{product}', [App\Http\Controllers\Admin\ProductController::class, 'destroy'])->whereNumber('product')->name('products.destroy');

    Route::post('/products/{product}/images', [App\Http\Controllers\Admin\ProductImageController::class, 'store'])->whereNumber('product')->name('products.images.store');
    Route::put('/products/{product}/images/order', [App\Http\Controllers\Admin\ProductImageController::class, 'reorder'])->whereNumber('product')->name('products.images.reorder');
    Route::put('/products/{product}/images/{image}', [App\Http\Controllers\Admin\ProductImageController::class, 'update'])->whereNumber(['product', 'image'])->name('products.images.update');
    Route::delete('/products/{product}/images/{image}', [App\Http\Controllers\Admin\ProductImageController::class, 'destroy'])->whereNumber(['product', 'image'])->name('products.images.destroy');

    Route::put('/products/{product}/stock', [App\Http\Controllers\Admin\ProductStockController::class, 'update'])->whereNumber('product')->name('products.stock.update');
    Route::post('/products/{product}/colours', [App\Http\Controllers\Admin\ProductStockController::class, 'storeColour'])->whereNumber('product')->name('products.colours.store');

    Route::get('/categories', [App\Http\Controllers\Admin\CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [App\Http\Controllers\Admin\CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/order', [App\Http\Controllers\Admin\CategoryController::class, 'reorder'])->name('categories.reorder');
    Route::put('/categories/{category}', [App\Http\Controllers\Admin\CategoryController::class, 'update'])->whereNumber('category')->name('categories.update');

    Route::get('/collections', [App\Http\Controllers\Admin\CollectionController::class, 'index'])->name('collections.index');
    Route::get('/collections/create', [App\Http\Controllers\Admin\CollectionController::class, 'create'])->name('collections.create');
    Route::post('/collections', [App\Http\Controllers\Admin\CollectionController::class, 'store'])->name('collections.store');
    Route::get('/collections/{collection}', [App\Http\Controllers\Admin\CollectionController::class, 'edit'])->whereNumber('collection')->name('collections.edit');
    Route::post('/collections/{collection}', [App\Http\Controllers\Admin\CollectionController::class, 'update'])->whereNumber('collection')->name('collections.update');

    Route::get('/inventory', [App\Http\Controllers\Admin\InventoryController::class, 'index'])->name('inventory.index');
    Route::put('/inventory/{variant}', [App\Http\Controllers\Admin\InventoryController::class, 'update'])->whereNumber('variant')->name('inventory.update');

    Route::get('/orders', [App\Http\Controllers\Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{number}', [App\Http\Controllers\Admin\OrderController::class, 'show'])->name('orders.show');
    Route::put('/orders/{number}/status', [App\Http\Controllers\Admin\OrderController::class, 'transition'])->name('orders.transition');

    Route::get('/customers', [App\Http\Controllers\Admin\CustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/export', [App\Http\Controllers\Admin\CustomerController::class, 'export'])->middleware('password.confirm')->name('customers.export');
    Route::get('/customers/{customer}', [App\Http\Controllers\Admin\CustomerController::class, 'show'])->whereNumber('customer')->name('customers.show');

    Route::get('/reports', App\Http\Controllers\Admin\ReportController::class)->name('reports');

    Route::get('/messages', [App\Http\Controllers\Admin\MessageController::class, 'index'])->name('messages.index');
    Route::put('/messages/{message}/read', [App\Http\Controllers\Admin\MessageController::class, 'read'])->whereNumber('message')->name('messages.read');

    Route::get('/settings', [App\Http\Controllers\Admin\SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings/announcement', [App\Http\Controllers\Admin\SettingsController::class, 'updateAnnouncement'])->name('settings.announcement');
    Route::post('/settings/home-image', [App\Http\Controllers\Admin\SettingsController::class, 'updateHomeImage'])->name('settings.home-image');
});
