<?php

declare(strict_types=1);

namespace App\Domain\Orders\Enums;

/**
 * The life of an order, as a state machine (DESIGN section 3). A status may
 * only become one listed in next(); TransitionOrder enforces it.
 */
enum OrderStatus: string
{
    case PaymentPending = 'payment_pending';
    case Placed = 'placed';
    case Confirmed = 'confirmed';
    case Packed = 'packed';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    /** @return list<self> */
    public function next(): array
    {
        return match ($this) {
            self::PaymentPending => [self::Placed, self::Cancelled],
            self::Placed => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Packed, self::Cancelled],
            self::Packed => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered, self::Returned],
            self::Delivered => [self::Returned],
            self::Cancelled, self::Returned => [],
        };
    }

    public function canBecome(self $status): bool
    {
        return in_array($status, $this->next(), true);
    }

    public function isFinal(): bool
    {
        return $this->next() === [];
    }

    /**
     * Cancelling puts the stock back. Returning asks the admin first
     * (DESIGN section 5), so it is not automatic.
     */
    public function returnsStock(): bool
    {
        return $this === self::Cancelled;
    }

    public function label(): string
    {
        return match ($this) {
            self::PaymentPending => 'Payment pending',
            self::Placed => 'Placed',
            self::Confirmed => 'Confirmed',
            self::Packed => 'Packed',
            self::Shipped => 'Shipped',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
            self::Returned => 'Returned',
        };
    }
}
