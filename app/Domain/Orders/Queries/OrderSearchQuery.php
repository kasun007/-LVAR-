<?php

declare(strict_types=1);

namespace App\Domain\Orders\Queries;

use App\Domain\Orders\Enums\OrderStatus;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** ADM-7: orders searched and filtered by status and date. */
final readonly class OrderSearchQuery
{
    public const int PER_PAGE = 20;

    public function __construct(private string $timezone) {}

    /** @return LengthAwarePaginator<int, Order> */
    public function handle(?string $search, ?OrderStatus $status, ?CarbonImmutable $from, ?CarbonImmutable $to): LengthAwarePaginator
    {
        $term = $search === null ? '' : trim($search);

        return Order::query()
            ->when($term !== '', function (Builder $query) use ($term): void {
                $like = '%'.addcslashes(mb_strtolower($term), '%_\\').'%';
                $query->where(fn (Builder $inner) => $inner
                    ->whereRaw('lower(number) like ?', [$like])
                    ->orWhereRaw('lower(name) like ?', [$like])
                    ->orWhereRaw('lower(email) like ?', [$like])
                    ->orWhereRaw('phone like ?', [$like]));
            })
            ->when($status, fn (Builder $query, OrderStatus $status) => $query->where('status', $status))
            ->when($from, fn (Builder $query, CarbonImmutable $from) => $query->where('created_at', '>=', $from->startOfDay()->shiftTimezone($this->timezone)->utc()))
            ->when($to, fn (Builder $query, CarbonImmutable $to) => $query->where('created_at', '<=', $to->endOfDay()->shiftTimezone($this->timezone)->utc()))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }
}
