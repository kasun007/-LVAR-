<?php

declare(strict_types=1);

namespace App\Domain\Wishlist\Queries;

use App\Domain\Bag\Data\Shopper;
use App\Domain\Catalogue\Queries\ProductRelations;
use App\Models\Product;
use App\Models\WishlistItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** The products a shopper saved (PAGE-5), newest first. */
final class WishlistQuery
{
    /** @return Builder<WishlistItem> */
    public function items(Shopper $shopper): Builder
    {
        return $shopper->isGuest()
            ? WishlistItem::query()->whereNull('user_id')->where('guest_token', $shopper->guestToken)
            : WishlistItem::query()->where('user_id', $shopper->userId);
    }

    /** @return list<int> */
    public function productIds(Shopper $shopper): array
    {
        return array_values(array_map('intval', $this->items($shopper)->pluck('product_id')->all()));
    }

    /** @return Collection<int, Product> */
    public function products(Shopper $shopper): Collection
    {
        return Product::query()
            ->published()
            ->whereIn('id', $this->items($shopper)->select('product_id'))
            ->with(ProductRelations::CARD)
            ->orderBy('name')
            ->get();
    }
}
