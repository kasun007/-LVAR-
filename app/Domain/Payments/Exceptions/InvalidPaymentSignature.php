<?php

declare(strict_types=1);

namespace App\Domain\Payments\Exceptions;

use DomainException;

/** The message did not come from the gateway, or was changed on the way. */
final class InvalidPaymentSignature extends DomainException
{
    public static function make(): self
    {
        return new self('The payment message signature is not valid.');
    }
}
