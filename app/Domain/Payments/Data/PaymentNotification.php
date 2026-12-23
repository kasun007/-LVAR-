<?php

declare(strict_types=1);

namespace App\Domain\Payments\Data;

use App\Domain\Payments\Enums\PaymentStatus;
use App\Domain\Shared\Money;

/**
 * A verified message from a payment gateway, in the store's terms.
 */
final readonly class PaymentNotification
{
    /**
     * @param  array<string, string>  $payload  the message with card fields removed, safe to store
     */
    public function __construct(
        public string $orderNumber,
        public string $gatewayReference,
        public Money $amount,
        public string $currency,
        public PaymentStatus $status,
        public array $payload,
    ) {}
}
