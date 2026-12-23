<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Data;

use App\Domain\Catalogue\Enums\ProductSort;

/**
 * What the shopper asked the product grid for, read safely from the
 * address (CAT-6, CAT-7). Anything unknown falls back to a default rather
 * than failing, so a shared or old link always opens.
 */
final readonly class ProductFilters
{
    private function __construct(
        public ?string $category,
        public ProductSort $sort,
        public int $page,
        private ProductSort $defaultSort,
    ) {}

    /**
     * @param  array<array-key, mixed>  $query  the request's query string
     * @param  list<string>  $categories  slugs of visible categories
     */
    public static function fromQuery(
        array $query,
        array $categories,
        ProductSort $defaultSort = ProductSort::Featured,
    ): self {
        return new self(
            category: self::category($query['category'] ?? null, $categories),
            sort: self::sort($query['sort'] ?? null, $defaultSort),
            page: self::page($query['page'] ?? null),
            defaultSort: $defaultSort,
        );
    }

    /**
     * The one official address for these filters (DESIGN section 11):
     * defaults are left out so equal lists share one address.
     *
     * @return array{category?: string, sort?: string, page?: int}
     */
    public function toQuery(): array
    {
        $query = [];

        if ($this->category !== null) {
            $query['category'] = $this->category;
        }

        if ($this->sort !== $this->defaultSort) {
            $query['sort'] = $this->sort->value;
        }

        if ($this->page > 1) {
            $query['page'] = $this->page;
        }

        return $query;
    }

    /** @param  list<string>  $categories */
    private static function category(mixed $value, array $categories): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $slug = strtolower(trim($value));

        return in_array($slug, $categories, true) ? $slug : null;
    }

    private static function sort(mixed $value, ProductSort $default): ProductSort
    {
        return is_string($value) ? (ProductSort::tryFrom($value) ?? $default) : $default;
    }

    private static function page(mixed $value): int
    {
        if (! is_string($value) && ! is_int($value)) {
            return 1;
        }

        $page = filter_var($value, FILTER_VALIDATE_INT);

        return is_int($page) && $page > 1 ? $page : 1;
    }
}
