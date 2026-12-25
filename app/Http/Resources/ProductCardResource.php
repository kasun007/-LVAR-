<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Catalogue\Enums\ImageView;
use App\Models\Colour;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A product as a card shows it (CAT-1 to CAT-5): image and hover image per
 * colour, name, price, label, colours, and which sizes can be added.
 * Stock counts are never sent, only whether a size is available.
 *
 * Needs ProductRelations::CARD loaded.
 *
 * @mixin Product
 */
final class ProductCardResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $colours = $this->resource->colours();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'url' => route('products.show', $this->slug, absolute: false),
            'price' => $this->price_lkr,
            'priceFormatted' => $this->price()->format(),
            'label' => $this->label?->label(),
            'soldOut' => $this->resource->isSoldOut(),
            'colours' => array_map(fn (Colour $colour): array => [
                'id' => $colour->id,
                'name' => $colour->name,
                'hex' => $colour->hex,
                'image' => $this->imageFor($colour->id, first: true),
                'hoverImage' => $this->imageFor($colour->id, first: false),
            ], $colours),
            'variants' => $this->variants
                ->sortBy(fn (ProductVariant $variant): int => $variant->size->position())
                ->values()
                ->map(fn (ProductVariant $variant): array => [
                    'id' => $variant->id,
                    'colourId' => $variant->colour_id,
                    'size' => $variant->size->value,
                    'inStock' => $variant->isInStock(),
                ])
                ->all(),
        ];
    }

    /**
     * The main picture for a colour, or the one that fades in on hover:
     * the back view when there is one, otherwise the next picture (CAT-3).
     *
     * @return array<string, mixed>|null
     */
    private function imageFor(int $colourId, bool $first): ?array
    {
        $images = $this->images->filter(fn (ProductImage $image): bool => $image->colour_id === $colourId || $image->colour_id === null)->values();

        $front = $images->firstWhere('view', ImageView::Front) ?? $images->first();

        if ($first) {
            return $front instanceof ProductImage ? (new ImageResource($front))->resolve() : null;
        }

        $hover = $images->firstWhere('view', ImageView::Back)
            ?? $images->first(fn (ProductImage $image): bool => ! $image->is($front));

        return $hover instanceof ProductImage ? (new ImageResource($hover))->resolve() : null;
    }
}
