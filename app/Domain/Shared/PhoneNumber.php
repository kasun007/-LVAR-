<?php

declare(strict_types=1);

namespace App\Domain\Shared;

use App\Domain\Shared\Exceptions\InvalidPhoneNumber;

/**
 * A Sri Lankan phone number, stored in one format (E.164: +94 and nine digits)
 * whether the shopper typed "077 123 4567" or "+94 77 123 4567".
 */
final readonly class PhoneNumber
{
    private const string COUNTRY_CODE = '94';

    private function __construct(public string $e164) {}

    public static function parse(string $input): self
    {
        // People write numbers with spaces, dashes, dots and brackets.
        $compact = preg_replace('/[\s\-.()]/', '', $input) ?? '';

        if (preg_match('/^(?:\+94|0094|94|0)([1-9]\d{8})$/', $compact, $matches) !== 1) {
            throw InvalidPhoneNumber::for($input);
        }

        return new self('+'.self::COUNTRY_CODE.$matches[1]);
    }

    /** "077 123 4567", the way people write it in Sri Lanka. */
    public function display(): string
    {
        $national = '0'.substr($this->e164, 3);

        return substr($national, 0, 3).' '.substr($national, 3, 3).' '.substr($national, 6);
    }

    public function equals(self $other): bool
    {
        return $this->e164 === $other->e164;
    }
}
