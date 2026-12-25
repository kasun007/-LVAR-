<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Actions;

use App\Domain\Catalogue\CatalogueCache;
use App\Models\Category;
use Illuminate\Support\Facades\DB;

/** Puts categories in the order shoppers see them (ADM-3). */
final readonly class ReorderCategories
{
    public function __construct(private CatalogueCache $cache) {}

    /** @param  list<int>  $ids  in the new order */
    public function handle(array $ids): void
    {
        DB::transaction(function () use ($ids): void {
            foreach ($ids as $position => $id) {
                Category::query()->whereKey($id)->update(['position' => $position]);
            }
        });

        $this->cache->clear();
    }
}
