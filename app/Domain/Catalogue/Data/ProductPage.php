<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Data;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;

final readonly class ProductPage
{
    /**
     * @param  Collection<int, Product>  $products
     */
    public function __construct(
        public Collection $products,
        public int $total,
        public bool $hasMore,
    ) {}
}
