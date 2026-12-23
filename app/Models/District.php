<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One of Sri Lanka's 25 districts, the area a delivery rate applies to.
 *
 * @property int $id
 * @property string $name
 * @property string $province
 * @property-read \Illuminate\Database\Eloquent\Collection<int, City> $cities
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ShippingRate> $shippingRates
 */
#[Fillable(['name', 'province'])]
class District extends Model
{
    /** @return HasMany<City, $this> */
    public function cities(): HasMany
    {
        return $this->hasMany(City::class)->orderBy('name');
    }

    /** @return HasMany<ShippingRate, $this> */
    public function shippingRates(): HasMany
    {
        return $this->hasMany(ShippingRate::class);
    }
}
