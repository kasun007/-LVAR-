<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Queries;

use App\Domain\Catalogue\Data\ProductFilters;
use App\Domain\Catalogue\Data\ProductPage;
use App\Domain\Catalogue\Enums\ProductSort;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

/**
 * The product grid for Clothing and New Arrivals (CAT-6, CAT-7, PAGE-3).
 *
 * "Show more" asks for the next page; the grid then holds every product up
 * to that page, so a shared address with ?page=2 always shows the same 48.
 * id is always the last sort, so no product appears twice.
 */
final class ProductListQuery
{
    public const int PER_PAGE = 24;

    public function handle(ProductFilters $filters): ProductPage
    {
        $query = Product::query()
            ->published()
            ->when($filters->category, fn (Builder $query, string $slug) => $query->whereHas(
                'category',
                fn (Builder $category) => $category->where('slug', $slug)->where('is_visible', true),
            ));

        $total = (clone $query)->count();

        $products = $this->sorted($query, $filters->sort)
            ->with(ProductRelations::CARD)
            ->limit(self::PER_PAGE * $filters->page)
            ->get();

        return new ProductPage(
            products: $products,
            total: $total,
            hasMore: $products->count() < $total,
        );
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    private function sorted(Builder $query, ProductSort $sort): Builder
    {
        match ($sort) {
            ProductSort::Featured => $query->orderByDesc('is_featured')->orderByDesc('published_at'),
            ProductSort::Newest => $query->orderByDesc('published_at'),
            ProductSort::PriceLowHigh => $query->orderBy('price_lkr'),
            ProductSort::PriceHighLow => $query->orderByDesc('price_lkr'),
            ProductSort::Bestselling => $query->orderByDesc('sold_count'),
        };

        return $query->orderBy('id');
    }
}
