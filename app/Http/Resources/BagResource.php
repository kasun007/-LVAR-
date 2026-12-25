<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Bag\Data\BagContents;
use App\Domain\Bag\Data\BagContentsLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The bag as the drawer and checkout show it. Every figure is worked out
 * on the server; the browser only shows it.
 *
 * @property BagContents $resource
 */
final class BagResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $totals = $this->resource->totals;

        return [
            'count' => $totals->itemCount,
            'lines' => array_map(fn (BagContentsLine $line): array => [
                'id' => $line->item->id,
                'variantId' => $line->item->product_variant_id,
                'name' => $line->name,
                'url' => route('products.show', $line->slug, absolute: false),
                'colour' => $line->colour,
                'size' => $line->size,
                'unitPrice' => $line->unitPrice->rupees,
                'unitPriceFormatted' => $line->unitPrice->format(),
                'quantity' => $line->quantity,
                'maxQuantity' => $line->maxQuantity,
                'totalFormatted' => $line->total()->format(),
                'available' => $line->available,
                'image' => $line->image === null ? null : (new ImageResource($line->image))->resolve($request),
            ], $this->resource->lines),
            'subtotal' => $totals->subtotal->rupees,
            'subtotalFormatted' => $totals->subtotal->format(),
            'shippingFormatted' => $totals->shipping?->format(),
            'total' => $totals->total->rupees,
            'totalFormatted' => $totals->total->format(),
        ];
    }
}
