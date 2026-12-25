<?php

declare(strict_types=1);

namespace App\Domain\Bag\Actions;

use App\Domain\Bag\Data\Shopper;
use App\Domain\Bag\ShopperBag;
use App\Models\BagItem;

/** Takes a line out of the shopper's own bag (BAG-2). */
final readonly class RemoveBagItem
{
    public function __construct(private ShopperBag $bags) {}

    public function handle(Shopper $shopper, int $itemId): void
    {
        $bag = $this->bags->find($shopper);

        BagItem::query()
            ->where('bag_id', $bag?->id)
            ->findOrFail($itemId)
            ->delete();
    }
}
