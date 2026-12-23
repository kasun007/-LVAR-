<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

use DomainException;

final class InvalidPhoneNumber extends DomainException
{
    public static function for(string $input): self
    {
        return new self('Enter a Sri Lankan phone number, such as 077 123 4567.');
    }
}
