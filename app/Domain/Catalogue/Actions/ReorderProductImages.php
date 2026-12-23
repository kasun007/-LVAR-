<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Actions;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Puts a product's images in the order an admin chose (ADM-2). The list
 * must name every image of this product exactly once.
 */
final class ReorderProductImages
{
    /** @param  list<int>  $imageIds  in the new order */
    public function handle(Product $product, array $imageIds): void
    {
        DB::transaction(function () use ($product, $imageIds): void {
            $current = ProductImage::query()
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->pluck('id')
                ->all();

            $given = $imageIds;
            sort($current);
            sort($given);

            if ($given !== $current) {
                throw new InvalidArgumentException('The new order must list each of the product’s images once.');
            }

            foreach ($imageIds as $position => $id) {
                ProductImage::query()->whereKey($id)->update(['position' => $position]);
            }
        });
    }
}
