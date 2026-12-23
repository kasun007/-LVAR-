<?php

declare(strict_types=1);

use App\Domain\Shared\Exceptions\InvalidPhoneNumber;
use App\Domain\Shared\PhoneNumber;

it('CHK-1 stores local and international forms as one number', function (string $input): void {
    expect(PhoneNumber::parse($input)->e164)->toBe('+94771234567');
})->with([
    'local with spaces' => '077 123 4567',
    'international with spaces' => '+94 77 123 4567',
    'local without spaces' => '0771234567',
    'international without plus' => '94771234567',
    'with dashes' => '077-123-4567',
    'with brackets' => '(077) 123 4567',
    'international with 00' => '0094 77 123 4567',
]);

it('CHK-1 accepts a Colombo landline', function (): void {
    expect(PhoneNumber::parse('011 234 5678')->e164)->toBe('+94112345678');
});

it('CHK-1 refuses numbers that are too short or too long', function (string $input): void {
    PhoneNumber::parse($input);
})->with([
    'short' => '077 123 456',
    'very short' => '12345',
    'long' => '077 123 45678',
    'empty' => '',
])->throws(InvalidPhoneNumber::class);

it('CHK-1 refuses numbers from other countries', function (): void {
    PhoneNumber::parse('+44 20 7946 0958');
})->throws(InvalidPhoneNumber::class);

it('CHK-1 refuses letters', function (): void {
    PhoneNumber::parse('077 ABC 4567');
})->throws(InvalidPhoneNumber::class);

it('CHK-1 refuses a national number that starts with 0', function (): void {
    PhoneNumber::parse('+94 07 123 4567');
})->throws(InvalidPhoneNumber::class);

it('shows the number the way people write it in Sri Lanka', function (): void {
    expect(PhoneNumber::parse('+94771234567')->display())->toBe('077 123 4567');
});

it('compares by the stored number', function (): void {
    expect(PhoneNumber::parse('077 123 4567')->equals(PhoneNumber::parse('+94 77 123 4567')))->toBeTrue();
});
