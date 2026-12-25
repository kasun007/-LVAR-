<?php

declare(strict_types=1);

namespace App\Domain\Payments\Actions;

use App\Domain\Orders\Actions\TransitionOrder;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Payments\Data\PaymentNotification;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Domain\Payments\Events\PaymentNeedsAttention;
use App\Domain\Payments\Exceptions\UnknownPayment;
use App\Domain\Payments\PaymentManager;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

/**
 * Acts on a verified message from a payment gateway (DESIGN section 5).
 * The only place a payment becomes paid.
 *
 * - The signature is checked first, by the gateway.
 * - The amount and currency must match the payment on record.
 * - The payment row is locked, and a message that was already handled
 *   changes nothing, so the same message can safely arrive twice.
 * - Money for a cancelled order keeps the order cancelled, marks the
 *   payment for review and alerts the admin.
 * - A charge-back is recorded and the admin alerted; the order's status is
 *   left for a person to decide.
 */
final readonly class HandlePaymentNotification
{
    public function __construct(
        private PaymentManager $payments,
        private TransitionOrder $transition,
        private string $currency,
    ) {}

    /** @param  array<array-key, mixed>  $payload */
    public function handle(string $gateway, array $payload): Payment
    {
        $notification = $this->payments->gateway($gateway)->readNotification($payload);

        [$payment, $alert] = DB::transaction(function () use ($gateway, $notification): array {
            $order = Order::query()->where('number', $notification->orderNumber)->first()
                ?? throw UnknownPayment::forOrder($notification->orderNumber);

            /** @var Payment|null $payment */
            $payment = Payment::query()
                ->where('order_id', $order->id)
                ->where('gateway', $gateway)
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if (! $payment instanceof Payment) {
                throw UnknownPayment::forOrder($notification->orderNumber);
            }

            $alreadyHandled = $payment->verified_at !== null
                && $payment->gateway_reference === $notification->gatewayReference
                && ($payment->status === $notification->status || $payment->status === PaymentStatus::NeedsReview);

            if ($alreadyHandled) {
                return [$payment, null];
            }

            $matches = $notification->amount->rupees === $payment->amount_lkr
                && strtoupper($notification->currency) === $this->currency;

            $status = $this->decide($order, $notification, $matches);

            $payment->forceFill([
                'gateway_reference' => $notification->gatewayReference,
                'status' => $status,
                'raw_payload' => $notification->payload,
                'verified_at' => now(),
            ])->save();

            if ($status === PaymentStatus::Paid && $order->status === OrderStatus::PaymentPending) {
                $this->transition->handle($order, OrderStatus::Placed, note: 'Payment received.');
            }

            $alert = match (true) {
                ! $matches => 'The amount or currency PayHere reported does not match the order.',
                $status === PaymentStatus::NeedsReview => 'Payment arrived after the order was cancelled. Refund it or fulfil the order.',
                $status === PaymentStatus::ChargedBack => 'The customer\'s bank reversed this payment.',
                default => null,
            };

            return [$payment, $alert];
        });

        if ($alert !== null) {
            PaymentNeedsAttention::dispatch($payment, $alert);
        }

        return $payment;
    }

    private function decide(Order $order, PaymentNotification $notification, bool $matches): PaymentStatus
    {
        if (! $matches) {
            return PaymentStatus::NeedsReview;
        }

        if ($notification->status === PaymentStatus::Paid && $order->status === OrderStatus::Cancelled) {
            return PaymentStatus::NeedsReview;
        }

        return $notification->status;
    }
}
