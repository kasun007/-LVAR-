<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Reports\Queries\SalesReportQuery;
use App\Domain\Shared\Money;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** ADM-9: sales by day, product and category for a chosen period. */
final class ReportController extends Controller
{
    private const int MAX_DAYS = 366;

    public function __invoke(Request $request, SalesReportQuery $sales): Response
    {
        Gate::authorize('viewAny', Order::class);

        $today = CarbonImmutable::now((string) config('store.timezone'))->startOfDay();
        $to = $this->date($request->string('to')->toString()) ?? $today;
        $from = $this->date($request->string('from')->toString()) ?? $to->subDays(29);

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to, $from];
        }

        if ($from->diffInDays($to) > self::MAX_DAYS) {
            $from = $to->subDays(self::MAX_DAYS);
        }

        $report = $sales->handle($from, $to);
        $money = fn (array $rows): array => array_map(fn (array $row): array => [...$row, 'revenueFormatted' => Money::lkr($row['revenue'])->format()], $rows);

        return Inertia::render('admin/reports', [
            'filters' => ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')],
            'totals' => [
                'orders' => $report->orders,
                'revenue' => $report->revenue->format(),
                'average' => Money::lkr($report->orders === 0 ? 0 : intdiv($report->revenue->rupees, $report->orders))->format(),
            ],
            'days' => $money($report->days),
            'products' => $money($report->products),
            'categories' => $money($report->categories),
        ]);
    }

    private function date(string $value): ?CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        return CarbonImmutable::createFromFormat('Y-m-d', $value)?->startOfDay() ?: null;
    }
}
