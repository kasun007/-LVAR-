<?php

declare(strict_types=1);

use App\Domain\Payments\Enums\PaymentStatus;

it('CHK-4 lets the shopper try again only after a failed or cancelled payment', function (PaymentStatus $status): void {
    expect($status->allowsRetry())->toBe(in_array($status, [PaymentStatus::Failed, PaymentStatus::Cancelled], true));
})->with(PaymentStatus::cases());
