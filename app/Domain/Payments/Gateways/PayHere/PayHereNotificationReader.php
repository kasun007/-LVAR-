<?php

declare(strict_types=1);

namespace App\Domain\Payments\Gateways\PayHere;

use App\Domain\Payments\Data\PaymentNotification;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Domain\Payments\Exceptions\InvalidPaymentNotification;
use App\Domain\Payments\Exceptions\InvalidPaymentSignature;
use App\Domain\Shared\Money;

/**
 * Turns the message PayHere posts to notify_url into a PaymentNotification
 * (Adapter, DESIGN section 3): PayHere's field names stay in this folder.
 *
 * The signature is checked before anything else is read. Matching the
 * amount and currency against the payment on record is the caller's job,
 * because only the caller has the record.
 */
final readonly class PayHereNotificationReader
{
    /** Never stored or logged (DESIGN section 5). */
    private const array CARD_FIELDS = ['card_holder_name', 'card_no', 'card_expiry'];

    public function __construct(private PayHereSignature $signature) {}

    /**
     * @param  array<array-key, mixed>  $payload
     *
     * @throws InvalidPaymentSignature
     * @throws InvalidPaymentNotification
     */
    public function read(array $payload): PaymentNotification
    {
        $fields = $this->strings($payload);

        $this->verify($fields);

        return new PaymentNotification(
            orderNumber: $fields['order_id'],
            gatewayReference: $this->required($fields, 'payment_id'),
            amount: $this->money($fields['payhere_amount']),
            currency: $fields['payhere_currency'],
            status: $this->status($fields['status_code']),
            payload: array_diff_key($fields, array_flip(self::CARD_FIELDS)),
        );
    }

    /** @param  array<string, string>  $fields */
    private function verify(array $fields): void
    {
        foreach (['merchant_id', 'order_id', 'payhere_amount', 'payhere_currency', 'status_code', 'md5sig'] as $field) {
            if (! isset($fields[$field])) {
                throw InvalidPaymentSignature::make();
            }
        }

        // Sign with our merchant ID, never the one in the message.
        $genuine = hash_equals($this->signature->merchantId, $fields['merchant_id'])
            && $this->signature->verifiesNotification(
                orderId: $fields['order_id'],
                amount: $fields['payhere_amount'],
                currency: $fields['payhere_currency'],
                statusCode: $fields['status_code'],
                signature: $fields['md5sig'],
            );

        if (! $genuine) {
            throw InvalidPaymentSignature::make();
        }
    }

    private function status(string $code): PaymentStatus
    {
        return match ($code) {
            '2' => PaymentStatus::Paid,
            '0' => PaymentStatus::Pending,
            '-1' => PaymentStatus::Cancelled,
            '-2' => PaymentStatus::Failed,
            '-3' => PaymentStatus::ChargedBack,
            default => throw InvalidPaymentNotification::because("unknown status code {$code}"),
        };
    }

    /** The store charges whole rupees, so anything but ".00" cannot match. */
    private function money(string $amount): Money
    {
        if (preg_match('/^(\d+)\.00$/', $amount, $matches) !== 1) {
            throw InvalidPaymentNotification::because("amount {$amount} is not whole rupees");
        }

        return Money::lkr((int) $matches[1]);
    }

    /** @param  array<string, string>  $fields */
    private function required(array $fields, string $field): string
    {
        return $fields[$field] ?? throw InvalidPaymentNotification::because("{$field} is missing");
    }

    /**
     * Keep only string fields: PayHere posts a flat form.
     *
     * @param  array<array-key, mixed>  $payload
     * @return array<string, string>
     */
    private function strings(array $payload): array
    {
        $fields = [];

        foreach ($payload as $key => $value) {
            if (is_string($key) && is_string($value)) {
                $fields[$key] = trim($value);
            }
        }

        return $fields;
    }
}
