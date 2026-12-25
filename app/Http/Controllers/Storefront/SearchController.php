<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Domain\Catalogue\Queries\ProductSearchQuery;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductCardResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Suggestions while typing in search (CAT-9). Returns JSON. */
final class SearchController extends Controller
{
    public function __invoke(Request $request, ProductSearchQuery $search): JsonResponse
    {
        $term = mb_substr($request->string('q')->toString(), 0, 100);

        return response()->json([
            'query' => $term,
            'products' => ProductCardResource::collection($search->handle($term))->resolve(),
        ]);
    }
}
