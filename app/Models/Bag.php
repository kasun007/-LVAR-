<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A shopper's bag: one per account, or one per guest token.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string|null $guest_token
 * @property CarbonImmutable|null $expires_at
 * @property-read Collection<int, BagItem> $items
 */
#[Fillable(['user_id', 'guest_token', 'expires_at'])]
class Bag extends Model
{
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    /** @return HasMany<BagItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(BagItem::class)->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
