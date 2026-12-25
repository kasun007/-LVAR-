<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Queries;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * "You may also like" (PDP-8): other products that are in stock, from the
 * same category first.
 */
final class RelatedProductsQuery
{
    public const int LIMIT = 4;

    /** @return Collection<int, Product> */
    public function handle(Product $product): Collection
    {
        return Product::query()
            ->published()
            ->whereKeyNot($product->id)
            ->whereHas('variants', fn (Builder $variants) => $variants->where('stock', '>', 0))
            ->orderByRaw('case when category_id = ? then 0 else 1 end', [$product->category_id])
            ->orderByDesc('sold_count')
            ->orderBy('id')
            ->with(ProductRelations::CARD)
            ->limit(self::LIMIT)
            ->get();
    }
}
