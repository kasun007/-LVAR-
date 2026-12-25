<?php

declare(strict_types=1);

namespace App\Domain\Bag\Actions;

use App\Domain\Bag\Data\BagChange;
use App\Domain\Bag\Data\Shopper;
use App\Domain\Bag\Exceptions\InsufficientStock;
use App\Domain\Bag\Exceptions\ProductUnavailable;
use App\Domain\Bag\ShopperBag;
use App\Models\BagItem;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

/**
 * Puts a size of a product in the shopper's bag (CAT-4, PDP-5). Adding a
 * size that is already there adds to its quantity. A line never holds more
 * than the stock, nor more than ten.
 */
final readonly class AddToBag
{
    public const int MAX_PER_LINE = 10;

    public function __construct(private ShopperBag $bags) {}

    /**
     * @throws ProductUnavailable
     * @throws InsufficientStock
     */
    public function handle(Shopper $shopper, int $variantId, int $quantity = 1): BagChange
    {
        $variant = ProductVariant::query()
            ->with('product')
            ->find($variantId);

        if (! $variant instanceof ProductVariant || ! $variant->product->status->isVisibleInStore() || $variant->product->trashed()) {
            throw ProductUnavailable::make();
        }

        if (! $variant->isInStock()) {
            throw InsufficientStock::soldOut($variant->size->value);
        }

        return DB::transaction(function () use ($shopper, $variant, $quantity): BagChange {
            $bag = $this->bags->findOrCreate($shopper);

            $item = BagItem::query()
                ->where('bag_id', $bag->id)
                ->where('product_variant_id', $variant->id)
                ->lockForUpdate()
                ->first() ?? new BagItem(['bag_id' => $bag->id, 'product_variant_id' => $variant->id, 'quantity' => 0]);

            $requested = $item->quantity + max(1, $quantity);
            $allowed = min($requested, $variant->stock, self::MAX_PER_LINE);

            $item->quantity = $allowed;
            $item->save();
            $bag->touch();

            return new BagChange($item, $requested, capped: $allowed < $requested);
        });
    }
}
