<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Payments\Enums\PaymentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A payment attempt. It becomes paid only from a verified gateway message
 * (CLAUDE.md). The stored message never holds card fields.
 *
 * @property int $id
 * @property int $order_id
 * @property string $gateway
 * @property string|null $gateway_reference
 * @property int $amount_lkr
 * @property PaymentStatus $status
 * @property array<string, string>|null $raw_payload
 * @property CarbonImmutable|null $verified_at
 * @property-read Order $order
 */
class Payment extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount_lkr' => 'integer',
            'raw_payload' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
