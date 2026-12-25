<?php

declare(strict_types=1);

namespace App\Domain\Payments\Exceptions;

use DomainException;

final class PaymentMethodUnavailable extends DomainException
{
    public static function make(): self
    {
        return new self('Choose a payment method.');
    }
}
