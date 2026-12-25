<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A product as its page shows it (PDP-1 to PDP-7). Needs
 * ProductRelations::DETAIL loaded.
 *
 * @mixin Product
 */
final class ProductDetailResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...(new ProductCardResource($this->resource))->resolve($request),
            'description' => $this->description,
            'information' => $this->information,
            'fabric' => $this->fabric,
            'care' => $this->care,
            'category' => [
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ],
            'images' => $this->images
                ->map(fn (ProductImage $image): array => (new ImageResource($image))->resolve($request))
                ->values()
                ->all(),
        ];
    }
}
