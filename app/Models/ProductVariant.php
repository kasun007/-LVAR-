<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Catalogue\Enums\Size;
use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One colour in one size: the thing that is stocked and sold (ADM-4).
 * Stock is not mass assignable; it changes only inside a locked
 * transaction (CLAUDE.md).
 *
 * @property int $id
 * @property int $product_id
 * @property int $colour_id
 * @property Size $size
 * @property string $sku
 * @property int $stock
 * @property-read Product $product
 * @property-read Colour $colour
 */
#[Fillable(['product_id', 'colour_id', 'size', 'sku'])]
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    protected $attributes = [
        'stock' => 0,
    ];

    protected function casts(): array
    {
        return [
            'size' => Size::class,
            'stock' => 'integer',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /** @return BelongsTo<Colour, $this> */
    public function colour(): BelongsTo
    {
        return $this->belongsTo(Colour::class);
    }

    public function isInStock(): bool
    {
        return $this->stock > 0;
    }
}
