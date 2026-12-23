<?php

declare(strict_types=1);

/*
| Payment methods offered at checkout (REQUIREMENTS section 10).
| Card payments go through PayHere's hosted page, so card numbers never
| reach the store (CHK-6). Cash on delivery needs no gateway.
*/

$sandbox = (bool) env('PAYHERE_SANDBOX', true);

return [

    // In the order shoppers see them. Remove one to stop offering it.
    'methods' => [
        'card' => [
            'label' => 'Credit or debit card',
            'note' => 'You enter card details on our payment partner’s secure page.',
            'gateway' => 'payhere',
        ],
        'cash_on_delivery' => [
            'label' => 'Cash on delivery',
            'note' => null,
            'gateway' => null,
        ],
    ],

    'payhere' => [
        'sandbox' => $sandbox,
        'merchant_id' => env('PAYHERE_MERCHANT_ID', ''),
        'merchant_secret' => env('PAYHERE_MERCHANT_SECRET', ''),
        'checkout_url' => $sandbox
            ? 'https://sandbox.payhere.lk/pay/checkout'
            : 'https://www.payhere.lk/pay/checkout',
        'currency' => 'LKR',
    ],

    // Unpaid card orders are cancelled after this many minutes (DESIGN section 5).
    'unpaid_order_minutes' => 30,

];
