<?php

declare(strict_types=1);

namespace App\Domain\Reports\Data;

use App\Domain\Shared\Money;

/** ADM-9: sales by day, product and category for a period. */
final readonly class SalesReport
{
    /**
     * @param  list<array{date: string, orders: int, revenue: int}>  $days
     * @param  list<array{name: string, quantity: int, revenue: int}>  $products
     * @param  list<array{name: string, quantity: int, revenue: int}>  $categories
     */
    public function __construct(
        public array $days,
        public array $products,
        public array $categories,
        public int $orders,
        public Money $revenue,
    ) {}
}
