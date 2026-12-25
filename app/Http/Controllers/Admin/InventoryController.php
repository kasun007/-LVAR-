<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Catalogue\Actions\SetVariantStock;
use App\Domain\Catalogue\Queries\LowStockQuery;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StockRequest;
use App\Http\Resources\Admin\LowStockResource;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** ADM-6: low and sold-out sizes, with their stock editable in place. */
final class InventoryController extends Controller
{
    public function index(LowStockQuery $lowStock): Response
    {
        Gate::authorize('viewAny', Product::class);

        return Inertia::render('admin/inventory', [
            'threshold' => LowStockQuery::THRESHOLD,
            'variants' => LowStockResource::collection($lowStock->handle())->resolve(),
        ]);
    }

    public function update(StockRequest $request, int $variant, SetVariantStock $set): RedirectResponse
    {
        Gate::authorize('update', Product::class);

        $variant = ProductVariant::query()->with('product')->findOrFail($variant);
        $set->handle($variant->product, [$variant->id => $request->stock()[$variant->id] ?? $variant->stock]);

        return back()->with('status', 'Stock saved.');
    }
}
