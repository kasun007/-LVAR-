<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Queries;

use App\Models\Category;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * The categories shoppers can filter by, in the order an admin set
 * (CAT-6, ADM-3). Cached; saving a category clears it.
 */
final readonly class VisibleCategoriesQuery
{
    public const string CACHE_KEY = 'visible-categories';

    public function __construct(private Cache $cache) {}

    /** @return list<array{name: string, slug: string}> */
    public function handle(): array
    {
        /** @var list<array{name: string, slug: string}> */
        return $this->cache->rememberForever(self::CACHE_KEY, fn (): array => Category::query()
            ->visible()
            ->get(['name', 'slug'])
            ->map(fn (Category $category): array => ['name' => $category->name, 'slug' => $category->slug])
            ->all());
    }

    /** @return list<string> */
    public function slugs(): array
    {
        return array_column($this->handle(), 'slug');
    }
}
