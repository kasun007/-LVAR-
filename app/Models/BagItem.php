<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One size of one colour in a bag, and how many. There is no price here:
 * prices are always read from the product (CLAUDE.md).
 *
 * @property int $id
 * @property int $bag_id
 * @property int $product_variant_id
 * @property int $quantity
 * @property-read Bag $bag
 * @property-read ProductVariant $variant
 */
#[Fillable(['bag_id', 'product_variant_id', 'quantity'])]
class BagItem extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    /** @return BelongsTo<Bag, $this> */
    public function bag(): BelongsTo
    {
        return $this->belongsTo(Bag::class);
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
