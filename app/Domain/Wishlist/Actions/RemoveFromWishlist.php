<?php

declare(strict_types=1);

namespace App\Domain\Wishlist\Actions;

use App\Domain\Bag\Data\Shopper;
use App\Domain\Wishlist\Queries\WishlistQuery;

/** Removes a product from the shopper's wishlist (CAT-5). */
final readonly class RemoveFromWishlist
{
    public function __construct(private WishlistQuery $wishlist) {}

    public function handle(Shopper $shopper, int $productId): void
    {
        $this->wishlist->items($shopper)->where('product_id', $productId)->delete();
    }
}
