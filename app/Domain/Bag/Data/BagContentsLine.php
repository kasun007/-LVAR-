<?php

declare(strict_types=1);

namespace App\Domain\Bag\Data;

use App\Domain\Shared\Money;
use App\Models\BagItem;
use App\Models\ProductImage;

/**
 * One line of a bag as the shopper sees it. A line whose product has sold
 * out or left the store stays visible but is not counted in the totals.
 */
final readonly class BagContentsLine
{
    public function __construct(
        public BagItem $item,
        public string $name,
        public string $slug,
        public string $colour,
        public string $size,
        public Money $unitPrice,
        public int $quantity,
        public int $maxQuantity,
        public bool $available,
        public ?ProductImage $image,
    ) {}

    public function total(): Money
    {
        return $this->unitPrice->times($this->quantity);
    }
}
