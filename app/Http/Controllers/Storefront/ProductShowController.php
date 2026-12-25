<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Domain\Catalogue\Queries\DeliveryEstimateQuery;
use App\Domain\Catalogue\Queries\ProductRelations;
use App\Domain\Catalogue\Queries\RelatedProductsQuery;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductCardResource;
use App\Http\Resources\ProductDetailResource;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

/** The product page (PDP-1 to PDP-8). Only published products open. */
final class ProductShowController extends Controller
{
    public function __invoke(string $slug, RelatedProductsQuery $related, DeliveryEstimateQuery $delivery): Response
    {
        $product = Product::query()
            ->published()
            ->where('slug', $slug)
            ->with(ProductRelations::DETAIL)
            ->firstOrFail();

        return Inertia::render('storefront/products/show', [
            'product' => (new ProductDetailResource($product))->resolve(),
            'related' => ProductCardResource::collection($related->handle($product))->resolve(),
            'deliveryEstimate' => $delivery->handle(),
        ]);
    }
}
