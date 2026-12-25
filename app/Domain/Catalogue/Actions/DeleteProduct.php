<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Actions;

use App\Domain\Catalogue\CatalogueCache;
use App\Domain\Catalogue\Enums\ProductStatus;
use App\Models\OrderItem;
use App\Models\Product;

/**
 * Deletes a product (ADM-1). A product that has been sold is archived and
 * never removed, so past orders keep it (DESIGN section 4).
 */
final readonly class DeleteProduct
{
    public function __construct(private CatalogueCache $cache) {}

    /** @return bool true when archived rather than deleted */
    public function handle(Product $product): bool
    {
        $sold = OrderItem::query()
            ->whereIn('product_variant_id', $product->variants()->select('id'))
            ->exists();

        if ($sold) {
            $product->forceFill(['status' => ProductStatus::Archived])->save();
        } else {
            $product->delete();
        }

        $this->cache->clear();

        return $sold;
    }
}
