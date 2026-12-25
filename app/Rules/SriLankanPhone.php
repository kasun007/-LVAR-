<?php

declare(strict_types=1);

namespace App\Rules;

use App\Domain\Shared\Exceptions\InvalidPhoneNumber;
use App\Domain\Shared\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A phone number PhoneNumber accepts, such as 077 123 4567 (CHK-1). */
final class SriLankanPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            PhoneNumber::parse(is_string($value) ? $value : '');
        } catch (InvalidPhoneNumber $exception) {
            $fail($exception->getMessage());
        }
    }
}
