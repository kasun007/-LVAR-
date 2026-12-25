<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Actions;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Sets how many of each colour and size are in stock (ADM-4, ADM-6), inside
 * a transaction with the rows locked, as every stock change must be.
 */
final class SetVariantStock
{
    /** @param  array<int, int>  $stock  variant id => new stock */
    public function handle(Product $product, array $stock): void
    {
        DB::transaction(function () use ($product, $stock): void {
            $variants = ProductVariant::query()
                ->where('product_id', $product->id)
                ->whereIn('id', array_keys($stock))
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($variants->count() !== count($stock)) {
                throw new InvalidArgumentException('Stock can only be set for this product’s sizes.');
            }

            foreach ($variants as $variant) {
                $variant->forceFill(['stock' => max(0, $stock[$variant->id])])->save();
            }
        });
    }
}
