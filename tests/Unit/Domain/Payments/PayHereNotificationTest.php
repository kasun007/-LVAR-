<?php

declare(strict_types=1);

use App\Domain\Payments\Enums\PaymentStatus;
use App\Domain\Payments\Exceptions\InvalidPaymentNotification;
use App\Domain\Payments\Exceptions\InvalidPaymentSignature;
use App\Domain\Payments\Gateways\PayHere\PayHereNotificationReader;
use App\Domain\Payments\Gateways\PayHere\PayHereSignature;

const MERCHANT_ID = '1211149';
const MERCHANT_SECRET = 'TestSecret123';

/**
 * A message as PayHere sends it to notify_url, signed the way PayHere signs it.
 * The test computes the signature itself, independently of the code under test.
 *
 * @param  array<string, string>  $overrides
 * @return array<string, string>
 */
function payHereMessage(array $overrides = []): array
{
    $message = [
        'merchant_id' => MERCHANT_ID,
        'order_id' => 'LF-1048',
        'payment_id' => '320025071278',
        'payhere_amount' => '24950.00',
        'payhere_currency' => 'LKR',
        'status_code' => '2',
        'status_message' => 'Successfully completed the payment.',
        'method' => 'VISA',
        'card_holder_name' => 'A Shopper',
        'card_no' => '************1292',
        'card_expiry' => '12/28',
        ...$overrides,
    ];

    $message['md5sig'] ??= strtoupper(md5(
        $message['merchant_id'].$message['order_id'].$message['payhere_amount']
        .$message['payhere_currency'].$message['status_code']
        .strtoupper(md5(MERCHANT_SECRET)),
    ));

    return $message;
}

/**
 * Change one field after signing, as an attacker would.
 *
 * @return array<string, string>
 */
function tampered(string $field, string $value): array
{
    return [...payHereMessage(), $field => $value];
}

function reader(): PayHereNotificationReader
{
    return new PayHereNotificationReader(
        new PayHereSignature(merchantId: MERCHANT_ID, merchantSecret: MERCHANT_SECRET),
    );
}

it('CHK-4 accepts a message with a good signature', function (): void {
    $notification = reader()->read(payHereMessage());

    expect($notification->orderNumber)->toBe('LF-1048')
        ->and($notification->gatewayReference)->toBe('320025071278')
        ->and($notification->amount->rupees)->toBe(24_950)
        ->and($notification->currency)->toBe('LKR')
        ->and($notification->status)->toBe(PaymentStatus::Paid);
});

it('CHK-4 refuses a message whose signed field was changed', function (string $field, string $value): void {
    reader()->read(tampered($field, $value));
})->with([
    'amount' => ['payhere_amount', '10.00'],
    'status' => ['status_code', '0'],
    'order' => ['order_id', 'LF-0001'],
    'currency' => ['payhere_currency', 'USD'],
])->throws(InvalidPaymentSignature::class);

it('CHK-4 refuses a message whose status was changed after signing', function (): void {
    $failed = payHereMessage(['status_code' => '-2']);

    reader()->read([...$failed, 'status_code' => '2']);
})->throws(InvalidPaymentSignature::class);

it('CHK-4 refuses a message with a changed signature', function (): void {
    reader()->read(tampered('md5sig', 'A01E39D92725560D1F6050C07F49345D'));
})->throws(InvalidPaymentSignature::class);

it('CHK-4 refuses a message with no signature', function (): void {
    $message = payHereMessage();
    unset($message['md5sig']);

    reader()->read($message);
})->throws(InvalidPaymentSignature::class);

it('CHK-4 refuses a message for another merchant, even if signed', function (): void {
    reader()->read(payHereMessage(['merchant_id' => '9999999']));
})->throws(InvalidPaymentSignature::class);

it('CHK-4 maps every PayHere status code', function (string $code, PaymentStatus $status): void {
    expect(reader()->read(payHereMessage(['status_code' => $code]))->status)->toBe($status);
})->with([
    'success' => ['2', PaymentStatus::Paid],
    'pending' => ['0', PaymentStatus::Pending],
    'cancelled' => ['-1', PaymentStatus::Cancelled],
    'failed' => ['-2', PaymentStatus::Failed],
    'charged back' => ['-3', PaymentStatus::ChargedBack],
]);

it('refuses a status code PayHere does not document', function (): void {
    reader()->read(payHereMessage(['status_code' => '7']));
})->throws(InvalidPaymentNotification::class);

it('refuses a signed message that is missing a field', function (string $field): void {
    $message = payHereMessage();
    unset($message[$field]);

    reader()->read($message);
})->with(['payment_id'])->throws(InvalidPaymentNotification::class);

it('refuses an amount that is not whole rupees', function (): void {
    reader()->read(payHereMessage(['payhere_amount' => '24950.50']));
})->throws(InvalidPaymentNotification::class);

it('refuses an amount with commas', function (): void {
    reader()->read(payHereMessage(['payhere_amount' => '24,950.00']));
})->throws(InvalidPaymentNotification::class);

it('CHK-6 removes card fields before the message is kept', function (): void {
    $payload = reader()->read(payHereMessage())->payload;

    expect($payload)->not->toHaveKeys(['card_holder_name', 'card_no', 'card_expiry'])
        ->and($payload)->toHaveKeys(['order_id', 'payment_id', 'status_code', 'method']);
});
