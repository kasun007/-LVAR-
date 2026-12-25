<?php

declare(strict_types=1);

namespace App\Domain\Orders\Actions;

use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Exceptions\InvalidTransition;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;

/**
 * Cancels card orders still unpaid after 30 minutes and returns their
 * stock (DESIGN section 5). Runs every five minutes.
 */
final readonly class CancelUnpaidOrders
{
    public function __construct(private TransitionOrder $transition) {}

    /** @return int how many orders were cancelled */
    public function handle(int $minutes = 30): int
    {
        $cancelled = 0;

        $orders = Order::query()
            ->where('status', OrderStatus::PaymentPending)
            ->where('created_at', '<', now()->subMinutes($minutes))
            ->orderBy('id')
            ->get();

        foreach ($orders as $order) {
            try {
                $this->transition->handle($order, OrderStatus::Cancelled, note: 'Not paid within '.$minutes.' minutes.');
            } catch (InvalidTransition) {
                // Paid in the meantime; leave it.
                continue;
            }

            Payment::query()
                ->where('order_id', $order->id)
                ->where('status', PaymentStatus::Pending)
                ->update(['status' => PaymentStatus::Cancelled]);

            $cancelled++;
        }

        return $cancelled;
    }
}
