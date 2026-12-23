<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Shared\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What one delivery method costs in one district, and how long it takes.
 * price_lkr is never mass assignable (DESIGN section 7).
 *
 * @property int $id
 * @property int $district_id
 * @property string $method
 * @property int $price_lkr
 * @property int $min_days
 * @property int $max_days
 */
#[Fillable(['district_id', 'method', 'min_days', 'max_days'])]
class ShippingRate extends Model
{
    protected function casts(): array
    {
        return [
            'price_lkr' => 'integer',
            'min_days' => 'integer',
            'max_days' => 'integer',
        ];
    }

    /** @return BelongsTo<District, $this> */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function price(): Money
    {
        return Money::lkr($this->price_lkr);
    }
}
