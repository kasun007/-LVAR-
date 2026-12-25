<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One store-wide setting, stored as JSON under a key.
 *
 * @property int $id
 * @property string $key
 * @property array<string, mixed> $value
 */
#[Fillable(['key', 'value'])]
class SiteSetting extends Model
{
    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }
}
