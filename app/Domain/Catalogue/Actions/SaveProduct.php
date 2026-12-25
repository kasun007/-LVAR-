<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Actions;

use App\Domain\Catalogue\CatalogueCache;
use App\Domain\Catalogue\Data\ProductData;
use App\Domain\Catalogue\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates or updates a product (ADM-1). Changes show in the store at once,
 * without a release. A new price affects only future orders, because
 * orders copy the price at sale (ADM-5).
 */
final readonly class SaveProduct
{
    public function __construct(private CatalogueCache $cache) {}

    public function handle(ProductData $data, ?Product $product = null): Product
    {
        $product = DB::transaction(function () use ($data, $product): Product {
            $product ??= new Product;

            $product->fill([
                'category_id' => $data->categoryId,
                'name' => $data->name,
                'slug' => $product->exists ? $product->slug : $this->uniqueSlug($data->name),
                'description' => $data->description,
                'information' => $data->information,
                'fabric' => $data->fabric,
                'care' => $data->care,
                'label' => $data->label,
                'is_featured' => $data->featured,
            ]);

            $product->forceFill([
                'price_lkr' => $data->price->rupees,
                'status' => $data->status,
                // First publication sets the date New Arrivals sort by.
                'published_at' => $data->status === ProductStatus::Published && $product->published_at === null
                    ? now()
                    : $product->published_at,
            ])->save();

            $product->collections()->sync($data->collectionIds);

            return $product;
        });

        $this->cache->clear();

        return $product;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $suffix = 2;

        while (Product::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
