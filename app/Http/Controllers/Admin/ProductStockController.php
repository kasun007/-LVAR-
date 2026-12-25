<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Catalogue\Actions\AddProductColour;
use App\Domain\Catalogue\Actions\SetVariantStock;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ColourRequest;
use App\Http\Requests\Admin\StockRequest;
use App\Models\Colour;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** ADM-4, ADM-6: stock by colour and size. */
final class ProductStockController extends Controller
{
    public function update(StockRequest $request, int $product, SetVariantStock $set): RedirectResponse
    {
        Gate::authorize('update', Product::class);

        $set->handle(Product::withTrashed()->findOrFail($product), $request->stock());

        return back()->with('status', 'Stock saved.');
    }

    public function storeColour(ColourRequest $request, int $product, AddProductColour $add): RedirectResponse
    {
        Gate::authorize('update', Product::class);

        $colour = $request->filled('colour_id')
            ? Colour::query()->findOrFail($request->integer('colour_id'))
            : Colour::query()->create(['name' => trim($request->string('name')->toString()), 'hex' => strtolower($request->string('hex')->toString())]);

        $add->handle(Product::withTrashed()->findOrFail($product), $colour, $request->sizes());

        return back()->with('status', "{$colour->name} added. Set its stock below.");
    }
}
