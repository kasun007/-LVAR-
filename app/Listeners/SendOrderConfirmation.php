<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Events\OrderPlaced;
use App\Domain\Orders\Events\OrderStatusChanged;
use App\Mail\OrderConfirmation;
use Illuminate\Support\Facades\Mail;

/**
 * CHK-8: emails the confirmation when an order is placed: at once for cash
 * on delivery, and once a card payment is confirmed.
 */
final class SendOrderConfirmation
{
    public function handle(OrderPlaced|OrderStatusChanged $event): void
    {
        $placed = $event instanceof OrderPlaced
            ? $event->order->status === OrderStatus::Placed
            : $event->from === OrderStatus::PaymentPending && $event->to === OrderStatus::Placed;

        if ($placed) {
            Mail::to($event->order->email)->queue(new OrderConfirmation($event->order));
        }
    }
}
