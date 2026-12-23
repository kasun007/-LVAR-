<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Exceptions;

use DomainException;

final class InvalidProductImage extends DomainException
{
    public static function tooLarge(): self
    {
        return new self('Choose an image of 10 MB or less.');
    }

    public static function unsupportedType(): self
    {
        return new self('Choose a JPEG, PNG or WebP image.');
    }

    public static function unreadable(): self
    {
        return new self('This image could not be read. Try saving it again and uploading the copy.');
    }
}
