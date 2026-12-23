<?php

declare(strict_types=1);

namespace App\Domain\Bag\Data;

use App\Domain\Shared\Money;

final readonly class BagTotals
{
    /**
     * @param  Money|null  $shipping  null until a delivery method and district are known
     */
    public function __construct(
        public Money $subtotal,
        public ?Money $shipping,
        public Money $total,
        public int $itemCount,
    ) {}
}
