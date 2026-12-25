<?php

declare(strict_types=1);

namespace App\Domain\Reports\Queries;

use App\Domain\Reports\Data\SalesReport;
use App\Domain\Reports\SalesStatuses;
use App\Domain\Shared\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

/**
 * ADM-9: sales by day, product and category for a chosen period. Days are
 * Sri Lankan days, not UTC ones. Unpaid and cancelled orders do not count.
 */
final readonly class SalesReportQuery
{
    public function __construct(private string $timezone) {}

    public function handle(CarbonImmutable $from, CarbonImmutable $to): SalesReport
    {
        $start = $from->startOfDay()->shiftTimezone($this->timezone)->utc();
        $end = $to->endOfDay()->shiftTimezone($this->timezone)->utc();
        $statuses = SalesStatuses::values();
        // The timezone is bound, never written into the SQL; GROUP BY 1 groups
        // by the first selected column, the local day.
        $perDay = DB::table('orders')
            ->whereIn('status', $statuses)
            ->whereBetween('placed_at', [$start, $end])
            ->selectRaw("(orders.placed_at AT TIME ZONE 'UTC' AT TIME ZONE ?)::date as day, count(*) as orders, sum(total_lkr) as revenue", [$this->timezone])
            ->groupByRaw('1')
            ->get()
            ->keyBy(fn (object $row): string => (string) ((array) $row)['day']);

        $days = [];

        foreach (CarbonPeriod::create($from->startOfDay(), $to->startOfDay()) as $day) {
            $key = $day->format('Y-m-d');
            $days[] = [
                'date' => $key,
                'orders' => (int) (((array) ($perDay[$key] ?? []))['orders'] ?? 0),
                'revenue' => (int) (((array) ($perDay[$key] ?? []))['revenue'] ?? 0),
            ];
        }

        $items = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->leftJoin('products', 'products.id', '=', 'product_variants.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->whereIn('orders.status', $statuses)
            ->whereBetween('orders.placed_at', [$start, $end]);

        $products = (clone $items)
            ->selectRaw('order_items.name as name, sum(order_items.quantity) as quantity, sum(order_items.quantity * order_items.unit_price_lkr) as revenue')
            ->groupBy('order_items.name')
            ->orderByDesc('revenue')
            ->orderBy('order_items.name')
            ->limit(20)
            ->get();

        $categories = (clone $items)
            ->selectRaw("coalesce(categories.name, 'Removed products') as name, sum(order_items.quantity) as quantity, sum(order_items.quantity * order_items.unit_price_lkr) as revenue")
            ->groupBy('categories.name')
            ->orderByDesc('revenue')
            ->get();

        $toRows = fn ($rows): array => array_values($rows->map(function (object $row): array {
            $values = (array) $row;

            return [
                'name' => (string) $values['name'],
                'quantity' => (int) $values['quantity'],
                'revenue' => (int) $values['revenue'],
            ];
        })->all());

        $revenue = array_sum(array_column($days, 'revenue'));

        return new SalesReport(
            days: $days,
            products: $toRows($products),
            categories: $toRows($categories),
            orders: array_sum(array_column($days, 'orders')),
            revenue: Money::lkr($revenue),
        );
    }
}
