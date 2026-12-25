<?php

declare(strict_types=1);

namespace App\Domain\Bag\Actions;

use App\Domain\Bag\Data\BagChange;
use App\Domain\Bag\Data\Shopper;
use App\Domain\Bag\Exceptions\InsufficientStock;
use App\Domain\Bag\ShopperBag;
use App\Models\BagItem;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Changes how many of a line the shopper wants (BAG-3), within the stock.
 * Only the shopper's own lines can be changed.
 */
final readonly class UpdateBagItem
{
    public function __construct(private ShopperBag $bags) {}

    /**
     * @throws ModelNotFoundException when the line is not in this shopper's bag
     * @throws InsufficientStock
     */
    public function handle(Shopper $shopper, int $itemId, int $quantity): BagChange
    {
        $bag = $this->bags->find($shopper);

        $item = BagItem::query()
            ->where('bag_id', $bag?->id)
            ->with('variant')
            ->findOrFail($itemId);

        if (! $item->variant->isInStock()) {
            throw InsufficientStock::soldOut($item->variant->size->value);
        }

        $requested = max(1, $quantity);
        $allowed = min($requested, $item->variant->stock, AddToBag::MAX_PER_LINE);

        $item->update(['quantity' => $allowed]);

        return new BagChange($item, $requested, capped: $allowed < $requested);
    }
}
