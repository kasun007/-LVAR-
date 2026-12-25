<?php

declare(strict_types=1);

namespace App\Domain\Payments\Gateways\PayHere;

use App\Domain\Payments\Contracts\PaymentGateway;
use App\Domain\Payments\Data\PaymentNotification;
use App\Domain\Payments\Data\PaymentStart;
use App\Domain\Shared\Money;
use App\Models\Order;
use App\Models\Payment;

/**
 * PayHere's hosted checkout (Adapter, DESIGN section 3). The shopper is sent
 * there with a form post; card numbers never touch the store (CHK-6).
 * PayHere's field names stay in this folder.
 */
final readonly class PayHereGateway implements PaymentGateway
{
    public function __construct(
        private PayHereSignature $signature,
        private PayHereNotificationReader $reader,
        private string $checkoutUrl,
        private string $currency,
        private string $returnUrl,
        private string $cancelUrl,
        private string $notifyUrl,
    ) {}

    public function start(Order $order, Payment $payment): PaymentStart
    {
        $amount = Money::lkr($payment->amount_lkr);
        [$first, $last] = array_pad(explode(' ', trim($order->name), 2), 2, '');

        return new PaymentStart($this->checkoutUrl, [
            'merchant_id' => $this->signature->merchantId,
            'return_url' => str_replace(['{number}', '{token}'], [$order->number, $order->access_token], $this->returnUrl),
            'cancel_url' => str_replace(['{number}', '{token}'], [$order->number, $order->access_token], $this->cancelUrl),
            'notify_url' => $this->notifyUrl,
            'order_id' => $order->number,
            'items' => "Order {$order->number}",
            'currency' => $this->currency,
            'amount' => PayHereSignature::amount($amount),
            'first_name' => $first,
            'last_name' => $last === '' ? $first : $last,
            'email' => $order->email,
            'phone' => $order->phone,
            'address' => trim($order->line_1.' '.($order->line_2 ?? '')),
            'city' => $order->city,
            'country' => 'Sri Lanka',
            'hash' => $this->signature->forCheckout($order->number, $amount, $this->currency),
        ]);
    }

    public function readNotification(array $payload): PaymentNotification
    {
        return $this->reader->read($payload);
    }
}
