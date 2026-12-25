<?php

declare(strict_types=1);

namespace App\Domain\Wishlist\Actions;

use App\Domain\Bag\Data\Shopper;
use App\Domain\Bag\Exceptions\ProductUnavailable;
use App\Models\Product;
use App\Models\WishlistItem;

/** Saves a product to the shopper's wishlist (CAT-5). Saving twice is harmless. */
final class AddToWishlist
{
    public function handle(Shopper $shopper, int $productId): void
    {
        if (! Product::query()->published()->whereKey($productId)->exists()) {
            throw ProductUnavailable::make();
        }

        WishlistItem::query()->firstOrCreate([
            'user_id' => $shopper->userId,
            'guest_token' => $shopper->isGuest() ? $shopper->guestToken : null,
            'product_id' => $productId,
        ]);
    }
}
