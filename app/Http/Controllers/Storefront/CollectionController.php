<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Domain\Catalogue\Queries\ProductRelations;
use App\Http\Controllers\Controller;
use App\Http\Resources\CollectionResource;
use App\Http\Resources\ProductCardResource;
use App\Models\Collection;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

/** Curated collections, each with its own page (PAGE-2). */
final class CollectionController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('storefront/collections/index', [
            'collections' => CollectionResource::collection(Collection::query()->visible()->get())->resolve(),
        ]);
    }

    public function show(string $slug): Response
    {
        $collection = Collection::query()
            ->where('slug', $slug)
            ->where('is_visible', true)
            ->firstOrFail();

        $products = $collection->products()
            ->where(fn (Builder $query) => $query->published())
            ->with(ProductRelations::CARD)
            ->orderBy('products.id')
            ->get();

        return Inertia::render('storefront/collections/show', [
            'collection' => (new CollectionResource($collection))->resolve(),
            'products' => ProductCardResource::collection($products)->resolve(),
        ]);
    }
}
