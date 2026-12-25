<?php

declare(strict_types=1);

namespace App\Domain\Bag\Queries;

use App\Domain\Bag\Actions\AddToBag;
use App\Domain\Bag\BagCalculator;
use App\Domain\Bag\Data\BagContents;
use App\Domain\Bag\Data\BagContentsLine;
use App\Domain\Bag\Data\BagLine;
use App\Domain\Bag\Data\Shopper;
use App\Domain\Bag\ShopperBag;
use App\Domain\Catalogue\Enums\ImageView;
use App\Domain\Shared\Money;
use App\Models\BagItem;
use App\Models\ProductImage;

/**
 * The shopper's bag with today's prices (BAG-2, BAG-3, CHK-5). Delivery is
 * unknown until checkout, so the total here is the subtotal.
 */
final readonly class BagContentsQuery
{
    public function __construct(
        private ShopperBag $bags,
        private BagCalculator $calculator,
    ) {}

    public function handle(Shopper $shopper, ?Money $shipping = null): BagContents
    {
        $bag = $this->bags->find($shopper);

        if ($bag === null) {
            return BagContents::empty();
        }

        $items = BagItem::query()
            ->where('bag_id', $bag->id)
            ->with(['variant.colour', 'variant.product.images'])
            ->orderBy('id')
            ->get();

        $lines = array_values($items->map(function (BagItem $item): BagContentsLine {
            $variant = $item->variant;
            $product = $variant->product;
            $available = $product->status->isVisibleInStore() && ! $product->trashed() && $variant->stock > 0;

            $images = $product->images->filter(fn (ProductImage $image): bool => $image->colour_id === $variant->colour_id || $image->colour_id === null);

            return new BagContentsLine(
                item: $item,
                name: $product->name,
                slug: $product->slug,
                colour: $variant->colour->name,
                size: $variant->size->value,
                unitPrice: $product->price(),
                quantity: $item->quantity,
                maxQuantity: max(1, min($variant->stock, AddToBag::MAX_PER_LINE)),
                available: $available,
                image: $images->firstWhere('view', ImageView::Front) ?? $images->first(),
            );
        })->all());

        $priced = array_map(
            fn (BagContentsLine $line): BagLine => new BagLine($line->unitPrice, $line->quantity),
            array_values(array_filter($lines, fn (BagContentsLine $line): bool => $line->available)),
        );

        return new BagContents($lines, $this->calculator->calculate($priced, $shipping));
    }

    /** How many pieces are in the bag, for the header (NAV-3). One query. */
    public function count(Shopper $shopper): int
    {
        $bag = $this->bags->find($shopper);

        return $bag === null ? 0 : (int) BagItem::query()->where('bag_id', $bag->id)->sum('quantity');
    }
}
