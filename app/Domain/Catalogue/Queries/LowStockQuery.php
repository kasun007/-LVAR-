<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Queries;

use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** ADM-6: sizes running low or sold out, on products still for sale. */
final class LowStockQuery
{
    public const int THRESHOLD = 3;

    /** @return Collection<int, ProductVariant> */
    public function handle(?int $limit = null): Collection
    {
        return $this->query()
            ->with(['product.images', 'colour'])
            ->orderBy('stock')
            ->orderBy('id')
            ->when($limit, fn (Builder $query, int $limit) => $query->limit($limit))
            ->get();
    }

    public function count(): int
    {
        return $this->query()->count();
    }

    /** @return Builder<ProductVariant> */
    private function query(): Builder
    {
        return ProductVariant::query()
            ->where('stock', '<=', self::THRESHOLD)
            ->whereHas('product', fn (Builder $product) => $product->published());
    }
}
