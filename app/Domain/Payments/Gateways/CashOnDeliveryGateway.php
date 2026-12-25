<?php

declare(strict_types=1);

namespace App\Domain\Payments\Gateways;

use App\Domain\Payments\Contracts\PaymentGateway;
use App\Domain\Payments\Data\PaymentNotification;
use App\Domain\Payments\Data\PaymentStart;
use App\Domain\Payments\Exceptions\InvalidPaymentSignature;
use App\Models\Order;
use App\Models\Payment;

/** Paid at the door: nothing to do online, and no messages to read. */
final class CashOnDeliveryGateway implements PaymentGateway
{
    public function start(Order $order, Payment $payment): PaymentStart
    {
        return PaymentStart::none();
    }

    public function readNotification(array $payload): PaymentNotification
    {
        throw InvalidPaymentSignature::make();
    }
}
