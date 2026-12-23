<?php

declare(strict_types=1);

namespace App\Domain\Payments\Exceptions;

use DomainException;

/** The message is genuine but cannot be understood. */
final class InvalidPaymentNotification extends DomainException
{
    public static function because(string $reason): self
    {
        return new self("The payment message cannot be read: {$reason}.");
    }
}
