<?php

declare(strict_types=1);

namespace App\Domain\Catalogue;

use App\Domain\Catalogue\Queries\VisibleCategoriesQuery;
use Illuminate\Contracts\Cache\Repository as Cache;

/** Clears what the storefront caches, after an admin saves (DESIGN section 11). */
final readonly class CatalogueCache
{
    public function __construct(private Cache $cache) {}

    public function clear(): void
    {
        $this->cache->forget(VisibleCategoriesQuery::CACHE_KEY);
    }
}
