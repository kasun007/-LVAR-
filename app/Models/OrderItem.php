<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Shared\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A line of an order: name, colour, size, SKU and price copied at the
 * moment of sale (ADM-5).
 *
 * @property int $id
 * @property int $order_id
 * @property int|null $product_variant_id
 * @property string $name
 * @property string $colour
 * @property string $size
 * @property string $sku
 * @property int $unit_price_lkr
 * @property int $quantity
 * @property-read ProductVariant|null $variant
 */
class OrderItem extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'unit_price_lkr' => 'integer',
            'quantity' => 'integer',
        ];
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function unitPrice(): Money
    {
        return Money::lkr($this->unit_price_lkr);
    }

    public function total(): Money
    {
        return $this->unitPrice()->times($this->quantity);
    }
}
