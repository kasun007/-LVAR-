<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A town within a district, for the delivery address (CHK-2).
 *
 * @property int $id
 * @property int $district_id
 * @property string $name
 * @property string|null $postal_code
 * @property-read District $district
 */
#[Fillable(['district_id', 'name', 'postal_code'])]
class City extends Model
{
    /** @return BelongsTo<District, $this> */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }
}
