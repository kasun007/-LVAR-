<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Queries;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Products matching what the shopper is typing (CAT-9): by name, category,
 * colour or fabric. Close spellings of the name match too, through the
 * trigram index (DESIGN section 5).
 */
final class ProductSearchQuery
{
    public const int LIMIT = 6;

    public const int MIN_LENGTH = 2;

    /** @return Collection<int, Product> */
    public function handle(string $term): Collection
    {
        $term = trim($term);

        if (mb_strlen($term) < self::MIN_LENGTH) {
            return new Collection;
        }

        $like = '%'.addcslashes(mb_strtolower($term), '%_\\').'%';

        return Product::query()
            ->published()
            ->where(fn (Builder $query) => $query
                ->whereRaw('lower(name) like ?', [$like])
                ->orWhereRaw('similarity(name, ?) > 0.3', [$term])
                ->orWhereRaw('lower(coalesce(fabric, \'\')) like ?', [$like])
                ->orWhereHas('category', fn (Builder $category) => $category->whereRaw('lower(name) like ?', [$like]))
                ->orWhereHas('variants.colour', fn (Builder $colour) => $colour->whereRaw('lower(name) like ?', [$like])))
            ->orderByRaw('similarity(name, ?) desc', [$term])
            ->orderBy('id')
            ->with(ProductRelations::CARD)
            ->limit(self::LIMIT)
            ->get();
    }
}
