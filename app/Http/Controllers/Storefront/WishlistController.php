<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Domain\Bag\Data\Shopper;
use App\Domain\Wishlist\Actions\AddToWishlist;
use App\Domain\Wishlist\Actions\RemoveFromWishlist;
use App\Domain\Wishlist\Queries\WishlistQuery;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductCardResource;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** The wishlist (CAT-5, PAGE-5). */
final class WishlistController extends Controller
{
    public function index(Shopper $shopper, WishlistQuery $wishlist): Response
    {
        return Inertia::render('storefront/wishlist', [
            'products' => ProductCardResource::collection($wishlist->products($shopper))->resolve(),
        ]);
    }

    public function update(Shopper $shopper, int $product, AddToWishlist $add): RedirectResponse
    {
        $add->handle($shopper, $product);

        return back();
    }

    public function destroy(Shopper $shopper, int $product, RemoveFromWishlist $remove): RedirectResponse
    {
        $remove->handle($shopper, $product);

        return back();
    }
}
