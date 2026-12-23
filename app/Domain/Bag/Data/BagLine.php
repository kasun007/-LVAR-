<?php

declare(strict_types=1);

namespace App\Domain\Bag\Data;

use App\Domain\Shared\Money;
use App\Domain\Shared\Quantity;

/**
 * One line of a bag as the calculator sees it: a unit price read from the
 * database, never from the browser, and how many.
 */
final readonly class BagLine
{
    public Quantity $quantity;

    public function __construct(
        public Money $unitPrice,
        int $quantity,
    ) {
        $this->quantity = Quantity::of($quantity);
    }

    public function total(): Money
    {
        return $this->unitPrice->times($this->quantity->value);
    }
}
