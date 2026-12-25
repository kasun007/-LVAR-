<?php

declare(strict_types=1);

namespace App\Domain\Payments;

use App\Domain\Payments\Contracts\PaymentGateway;
use App\Domain\Payments\Exceptions\PaymentMethodUnavailable;
use Closure;

/**
 * Picks the gateway for a payment (Factory, DESIGN section 3).
 */
final readonly class PaymentManager
{
    /**
     * @param  array<string, Closure(): PaymentGateway>  $gateways  built only when used
     */
    public function __construct(private array $gateways) {}

    public function gateway(string $name): PaymentGateway
    {
        $make = $this->gateways[$name] ?? throw PaymentMethodUnavailable::make();

        return $make();
    }
}
