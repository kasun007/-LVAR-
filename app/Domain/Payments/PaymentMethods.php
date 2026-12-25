<?php

declare(strict_types=1);

namespace App\Domain\Payments;

use App\Domain\Payments\Exceptions\PaymentMethodUnavailable;

/**
 * The payment methods offered at checkout, from config/payments.php
 * (REQUIREMENTS section 10).
 */
final readonly class PaymentMethods
{
    public const string CASH_ON_DELIVERY = 'cash_on_delivery';

    /**
     * @param  array<string, array{label: string, note: string|null, gateway: string|null}>  $methods
     */
    public function __construct(private array $methods) {}

    /** @return list<array{code: string, label: string, note: string|null}> */
    public function all(): array
    {
        $list = [];

        foreach ($this->methods as $code => $method) {
            $list[] = ['code' => $code, 'label' => $method['label'], 'note' => $method['note']];
        }

        return $list;
    }

    /** The gateway that takes this method's payment: payhere, or cash on delivery. */
    public function gatewayFor(string $code): string
    {
        if (! array_key_exists($code, $this->methods)) {
            throw PaymentMethodUnavailable::make();
        }

        return $this->methods[$code]['gateway'] ?? self::CASH_ON_DELIVERY;
    }
}
