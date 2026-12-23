<?php

declare(strict_types=1);

namespace App\Domain\Payments\Gateways\PayHere;

use App\Domain\Shared\Money;
use SensitiveParameter;

/**
 * PayHere's hashes (checked against the Checkout API page, December 2026):
 *
 *   checkout:     UPPER(MD5(merchant_id + order_id + amount + currency + UPPER(MD5(secret))))
 *   notification: UPPER(MD5(merchant_id + order_id + payhere_amount + payhere_currency
 *                           + status_code + UPPER(MD5(secret))))
 *
 * The secret stays on the server; only the finished hash is sent.
 */
final readonly class PayHereSignature
{
    public function __construct(
        public string $merchantId,
        #[SensitiveParameter] private string $merchantSecret,
    ) {}

    /** Two decimals, no commas: 24500 becomes "24500.00". */
    public static function amount(Money $money): string
    {
        return $money->toDecimalString();
    }

    public function forCheckout(string $orderId, Money $amount, string $currency): string
    {
        return $this->hash($orderId.self::amount($amount).$currency);
    }

    public function forNotification(string $orderId, string $amount, string $currency, string $statusCode): string
    {
        return $this->hash($orderId.$amount.$currency.$statusCode);
    }

    /** Compares in constant time, so the signature cannot be guessed by timing. */
    public function verifiesNotification(
        string $orderId,
        string $amount,
        string $currency,
        string $statusCode,
        string $signature,
    ): bool {
        return hash_equals(
            $this->forNotification($orderId, $amount, $currency, $statusCode),
            strtoupper($signature),
        );
    }

    private function hash(string $fields): string
    {
        return strtoupper(md5($this->merchantId.$fields.strtoupper(md5($this->merchantSecret))));
    }
}
