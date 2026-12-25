<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Actions;

use App\Domain\Catalogue\Enums\Size;
use App\Models\Colour;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Adds a colour to a product in the given sizes, each its own stock item
 * starting at none (ADM-4). Sizes it already has are left alone.
 */
final class AddProductColour
{
    /** @param  list<Size>  $sizes */
    public function handle(Product $product, Colour $colour, array $sizes): void
    {
        DB::transaction(function () use ($product, $colour, $sizes): void {
            foreach ($sizes as $size) {
                $exists = ProductVariant::query()
                    ->where('product_id', $product->id)
                    ->where('colour_id', $colour->id)
                    ->where('size', $size)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $variant = new ProductVariant([
                    'product_id' => $product->id,
                    'colour_id' => $colour->id,
                    'size' => $size,
                    'sku' => sprintf('LF-%04d-%s-%s', $product->id, strtoupper(substr(Str::slug($colour->name, ''), 0, 3)), $size->code()),
                ]);

                if (ProductVariant::query()->where('sku', $variant->sku)->exists()) {
                    $variant->sku .= '-'.$colour->id;
                }

                $variant->forceFill(['stock' => 0])->save();
            }
        });
    }
}
