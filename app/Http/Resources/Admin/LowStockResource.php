<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use App\Domain\Catalogue\Queries\LowStockQuery;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProductVariant */
final class LowStockResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $image = $this->product->images->firstWhere('colour_id', $this->colour_id) ?? $this->product->images->first();

        return [
            'id' => $this->id,
            'product' => $this->product->name,
            'editUrl' => route('admin.products.edit', $this->product_id, absolute: false),
            'colour' => $this->colour->name,
            'size' => $this->size->value,
            'sku' => $this->sku,
            'stock' => $this->stock,
            'status' => $this->stock === 0 ? 'Sold out' : ($this->stock <= LowStockQuery::THRESHOLD ? 'Low stock' : 'In stock'),
            'imageUrl' => $image instanceof ProductImage ? $image->url() : null,
        ];
    }
}
