<?php

declare(strict_types=1);

use App\Domain\Payments\Gateways\PayHere\PayHereSignature;
use App\Domain\Shared\Money;

/*
| Expected hashes were worked out with the shell's md5 tool from the
| formula on PayHere's Checkout API page, not with this code:
|   UPPER(MD5(merchant_id + order_id + amount + currency + UPPER(MD5(secret))))
*/

function signature(): PayHereSignature
{
    return new PayHereSignature(merchantId: '1211149', merchantSecret: 'TestSecret123');
}

it('CHK-6 matches a known checkout hash', function (): void {
    $hash = signature()->forCheckout('LF-1048', Money::lkr(24_950), 'LKR');

    expect($hash)->toBe('A01E39D92725560D1F6050C07F49345D');
});

it('CHK-6 signs amounts with two decimals and no commas', function (): void {
    $hash = signature()->forCheckout('LF-2000', Money::lkr(1_234_567), 'LKR');

    expect($hash)->toBe('5D22C7A86D6F78B2F9DEA7DC2957D8B2');
});

it('writes the amount the way PayHere reads it', function (int $rupees, string $amount): void {
    expect(PayHereSignature::amount(Money::lkr($rupees)))->toBe($amount);
})->with([
    [450, '450.00'],
    [24_950, '24950.00'],
    [1_234_567, '1234567.00'],
]);

it('matches a known notification signature', function (): void {
    $hash = signature()->forNotification('LF-1048', '24950.00', 'LKR', '2');

    expect($hash)->toBe('5B44AECBB5214BD21713BB6848222B39');
});

it('accepts the notification signature in any letter case', function (): void {
    expect(signature()->verifiesNotification(
        orderId: 'LF-1048',
        amount: '24950.00',
        currency: 'LKR',
        statusCode: '2',
        signature: strtolower('5B44AECBB5214BD21713BB6848222B39'),
    ))->toBeTrue();
});

it('refuses a notification signature made with another secret', function (): void {
    $other = new PayHereSignature(merchantId: '1211149', merchantSecret: 'SomeoneElse');

    expect($other->verifiesNotification('LF-1048', '24950.00', 'LKR', '2', '5B44AECBB5214BD21713BB6848222B39'))
        ->toBeFalse();
});

it('exposes the merchant it signs for', function (): void {
    expect(signature()->merchantId)->toBe('1211149');
});
