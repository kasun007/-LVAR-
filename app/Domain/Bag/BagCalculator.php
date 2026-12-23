<?php

declare(strict_types=1);

namespace App\Domain\Bag;

use App\Domain\Bag\Data\BagLine;
use App\Domain\Bag\Data\BagTotals;
use App\Domain\Shared\Money;

/**
 * Subtotal, delivery and total for a bag (BAG-3, CHK-5). The one place a
 * total is worked out, used by the bag drawer, checkout and PlaceOrder.
 */
final class BagCalculator
{
    /**
     * @param  list<BagLine>  $lines
     * @param  Money|null  $shipping  null while delivery is still unknown
     */
    public function calculate(array $lines, ?Money $shipping): BagTotals
    {
        $subtotal = Money::zero();
        $itemCount = 0;

        foreach ($lines as $line) {
            $subtotal = $subtotal->plus($line->total());
            $itemCount += $line->quantity->value;
        }

        return new BagTotals(
            subtotal: $subtotal,
            shipping: $shipping,
            total: $subtotal->plus($shipping ?? Money::zero()),
            itemCount: $itemCount,
        );
    }
}
