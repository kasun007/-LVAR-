<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Domain\Bag\Actions\AddToBag;
use App\Domain\Bag\Actions\RemoveBagItem;
use App\Domain\Bag\Actions\UpdateBagItem;
use App\Domain\Bag\Data\Shopper;
use App\Domain\Bag\Exceptions\InsufficientStock;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\AddToBagRequest;
use App\Http\Requests\Storefront\UpdateBagItemRequest;
use App\Models\BagItem;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** The bag page and its lines (BAG-1 to BAG-6). */
final class BagController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('storefront/bag');
    }

    public function store(AddToBagRequest $request, Shopper $shopper, AddToBag $add): RedirectResponse
    {
        $change = $add->handle($shopper, $request->integer('variant_id'), $request->integer('quantity', 1));

        $this->flashAdded($change->item);

        if ($change->capped) {
            $this->flashError(InsufficientStock::onlyLeft($change->item->quantity, $change->item->variant->size->value)->getMessage());
        }

        return back();
    }

    public function update(UpdateBagItemRequest $request, Shopper $shopper, int $item, UpdateBagItem $update): RedirectResponse
    {
        $change = $update->handle($shopper, $item, $request->integer('quantity'));

        if ($change->capped) {
            $this->flashError(InsufficientStock::onlyLeft($change->item->quantity, $change->item->variant->size->value)->getMessage());
        }

        return back();
    }

    public function destroy(Shopper $shopper, int $item, RemoveBagItem $remove): RedirectResponse
    {
        $remove->handle($shopper, $item);

        return back();
    }

    /** BAG-6: the toast names the product, colour and size. */
    private function flashAdded(BagItem $item): void
    {
        $item->loadMissing(['variant.colour', 'variant.product.images']);
        $variant = $item->variant;
        $image = $variant->product->images->firstWhere('colour_id', $variant->colour_id) ?? $variant->product->images->first();

        Inertia::flash('added', [
            'name' => $variant->product->name,
            'colour' => $variant->colour->name,
            'size' => $variant->size->value,
            'imageUrl' => $image?->url(),
        ]);
    }

    private function flashError(string $message): void
    {
        Inertia::flash('toast', ['type' => 'error', 'message' => $message]);
    }
}
