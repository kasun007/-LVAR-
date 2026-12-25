<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A delivery address saved to an account.
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $phone
 * @property string $line_1
 * @property string|null $line_2
 * @property int $district_id
 * @property int $city_id
 * @property-read District $district
 * @property-read City $city
 */
#[Fillable(['user_id', 'name', 'phone', 'line_1', 'line_2', 'district_id', 'city_id'])]
class Address extends Model
{
    /** @return BelongsTo<District, $this> */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /** @return BelongsTo<City, $this> */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }
}
