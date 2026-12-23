<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ColourFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A named colour with the swatch shown on cards (CAT-1).
 *
 * @property int $id
 * @property string $name
 * @property string $hex
 */
#[Fillable(['name', 'hex'])]
class Colour extends Model
{
    /** @use HasFactory<ColourFactory> */
    use HasFactory;
}
