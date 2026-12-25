<?php

declare(strict_types=1);

namespace App\Domain\Reports\Queries;

use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Reports\SalesStatuses;
use App\Domain\Shared\Money;
use App\Models\Order;

/** The figures at the top of the admin overview (picture 08). */
final readonly class OverviewQuery
{
    public function __construct(private string $timezone) {}

    /** @return array{salesToday: Money, ordersToPack: int, averageOrder: Money} */
    public function handle(): array
    {
        $today = now($this->timezone)->startOfDay()->utc();
        $sales = Order::query()->whereIn('status', SalesStatuses::values());

        $average = (clone $sales)->where('placed_at', '>=', now()->subDays(30))->avg('total_lkr');

        return [
            'salesToday' => Money::lkr((int) (clone $sales)->where('placed_at', '>=', $today)->sum('total_lkr')),
            'ordersToPack' => Order::query()->whereIn('status', [OrderStatus::Placed, OrderStatus::Confirmed])->count(),
            'averageOrder' => Money::lkr((int) round((float) $average)),
        ];
    }
}
