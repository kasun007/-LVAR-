<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Domain\Payments\Events\PaymentNeedsAttention;
use App\Mail\PaymentAttention;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

final class AlertAdminAboutPayment
{
    public function handle(PaymentNeedsAttention $event): void
    {
        $event->payment->loadMissing('order');

        // Log the order number only, never personal details (DESIGN section 7).
        Log::warning('Payment needs attention', ['order' => $event->payment->order->number, 'reason' => $event->reason]);

        Mail::to((string) config('store.admin_email'))->queue(new PaymentAttention($event->payment, $event->reason));
    }
}
