<?php

declare(strict_types=1);

namespace App\Domain\Payments\Contracts;

use App\Domain\Payments\Data\PaymentNotification;
use App\Domain\Payments\Data\PaymentStart;
use App\Models\Order;
use App\Models\Payment;

/**
 * A way of taking payment (Strategy, DESIGN section 3). Add one by writing
 * a class and registering it with PaymentManager; checkout does not change.
 */
interface PaymentGateway
{
    /** What the shopper does next: a redirect form, or nothing for cash on delivery. */
    public function start(Order $order, Payment $payment): PaymentStart;

    /**
     * Verifies the signature first.
     *
     * @param  array<array-key, mixed>  $payload
     *
     * @throws \App\Domain\Payments\Exceptions\InvalidPaymentSignature
     */
    public function readNotification(array $payload): PaymentNotification;
}
