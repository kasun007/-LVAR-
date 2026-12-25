<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Orders\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One change of an order's status, and who made it. Never edited or deleted;
 * the database refuses both.
 *
 * @property int $id
 * @property int $order_id
 * @property OrderStatus|null $from_status
 * @property OrderStatus $to_status
 * @property int|null $user_id
 * @property string|null $note
 * @property \Carbon\CarbonImmutable $created_at
 * @property-read User|null $user
 */
class OrderEvent extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'from_status' => OrderStatus::class,
            'to_status' => OrderStatus::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
