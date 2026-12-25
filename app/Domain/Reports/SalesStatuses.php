<?php

declare(strict_types=1);

namespace App\Domain\Reports;

use App\Domain\Orders\Enums\OrderStatus;

/** Which orders count as sales: placed onwards, but not unpaid or cancelled. */
final class SalesStatuses
{
    /** @return list<string> */
    public static function values(): array
    {
        return array_map(
            fn (OrderStatus $status): string => $status->value,
            [OrderStatus::Placed, OrderStatus::Confirmed, OrderStatus::Packed, OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Returned],
        );
    }
}
