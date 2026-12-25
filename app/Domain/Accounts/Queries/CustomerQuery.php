<?php

declare(strict_types=1);

namespace App\Domain\Accounts\Queries;

use App\Domain\Accounts\Enums\UserRole;
use App\Domain\Reports\SalesStatuses;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** ADM-10: customers with their order count and spending. */
final class CustomerQuery
{
    public const int PER_PAGE = 25;

    /** @return LengthAwarePaginator<int, User> */
    public function handle(?string $search): LengthAwarePaginator
    {
        $term = $search === null ? '' : trim($search);

        return $this->base()
            ->when($term !== '', function (Builder $query) use ($term): void {
                $like = '%'.addcslashes(mb_strtolower($term), '%_\\').'%';
                $query->where(fn (Builder $inner) => $inner
                    ->whereRaw('lower(name) like ?', [$like])
                    ->orWhereRaw('lower(email) like ?', [$like])
                    ->orWhereRaw("coalesce(phone, '') like ?", [$like]));
            })
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /** @return Builder<User> */
    public function base(): Builder
    {
        return User::query()
            ->where('role', UserRole::Customer)
            ->withCount('orders')
            ->withSum(['orders as spent_lkr' => fn (Builder $orders) => $orders->whereIn('status', SalesStatuses::values())], 'total_lkr');
    }
}
