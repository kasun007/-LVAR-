<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Domain\Catalogue\Data\ProductFilters;
use App\Domain\Catalogue\Enums\ProductSort;
use App\Domain\Catalogue\Queries\ProductListQuery;
use App\Domain\Catalogue\Queries\VisibleCategoriesQuery;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductCardResource;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Clothing and New Arrivals: the same grid with different defaults
 * (DESIGN section 6). Filters and sort live in the address (CAT-6).
 */
final class ProductIndexController extends Controller
{
    public function __invoke(Request $request, ProductListQuery $products, VisibleCategoriesQuery $categories): Response
    {
        $newArrivals = $request->routeIs('products.new-arrivals');

        $filters = ProductFilters::fromQuery(
            $request->query(),
            $categories->slugs(),
            defaultSort: $newArrivals ? ProductSort::Newest : ProductSort::Featured,
        );

        $page = $products->handle($filters);

        return Inertia::render('storefront/products/index', [
            'title' => $newArrivals ? 'New arrivals' : 'Clothing',
            'products' => ProductCardResource::collection($page->products)->resolve(),
            'total' => $page->total,
            'hasMore' => $page->hasMore,
            'filters' => [
                'category' => $filters->category,
                'sort' => $filters->sort->value,
                'page' => $filters->page,
                'defaultSort' => ($newArrivals ? ProductSort::Newest : ProductSort::Featured)->value,
            ],
            'categories' => $categories->handle(),
            'sorts' => array_map(
                fn (ProductSort $sort): array => ['value' => $sort->value, 'label' => $sort->label()],
                ProductSort::cases(),
            ),
            'canonical' => $request->url().($filters->toQuery() === [] ? '' : '?'.http_build_query($filters->toQuery())),
        ]);
    }
}
