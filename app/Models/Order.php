<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Shared\Money;
use Carbon\CarbonImmutable;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * An order, with the shopper's details and address copied as text when it
 * was placed. Nothing here is mass assignable: PlaceOrder and
 * TransitionOrder set it on purpose.
 *
 * @property int $id
 * @property string $number
 * @property string $checkout_key
 * @property int|null $user_id
 * @property string $access_token
 * @property OrderStatus $status
 * @property string $email
 * @property string $phone
 * @property string $name
 * @property string $line_1
 * @property string|null $line_2
 * @property string $district
 * @property string $city
 * @property string $shipping_method
 * @property int $subtotal_lkr
 * @property int $shipping_lkr
 * @property int $total_lkr
 * @property string $payment_method
 * @property CarbonImmutable|null $placed_at
 * @property CarbonImmutable $created_at
 * @property-read Collection<int, OrderItem> $items
 * @property-read Collection<int, OrderEvent> $events
 * @property-read Payment|null $payment
 * @property-read User|null $user
 */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $guarded = ['*'];

    protected $hidden = ['access_token'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal_lkr' => 'integer',
            'shipping_lkr' => 'integer',
            'total_lkr' => 'integer',
            'placed_at' => 'datetime',
        ];
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    /** @return HasMany<OrderEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->orderBy('id');
    }

    /** @return HasOne<Payment, $this> */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function total(): Money
    {
        return Money::lkr($this->total_lkr);
    }

    public function subtotal(): Money
    {
        return Money::lkr($this->subtotal_lkr);
    }

    public function shipping(): Money
    {
        return Money::lkr($this->shipping_lkr);
    }

    /** The link a guest uses to see their order (DESIGN section 5). */
    public function confirmationUrl(): string
    {
        return route('orders.confirmation', ['number' => $this->number, 'token' => $this->access_token]);
    }
}
