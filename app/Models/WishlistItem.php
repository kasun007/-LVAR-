<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A product a shopper saved (CAT-5, PAGE-5).
 *
 * @property int $id
 * @property int|null $user_id
 * @property string|null $guest_token
 * @property int $product_id
 * @property-read Product $product
 */
#[Fillable(['user_id', 'guest_token', 'product_id'])]
class WishlistItem extends Model
{
    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
