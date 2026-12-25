<?php

declare(strict_types=1);

namespace App\Domain\Payments\Events;

use App\Models\Payment;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** A payment an admin must look at: late, mismatched or charged back. */
final class PaymentNeedsAttention implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly Payment $payment,
        public readonly string $reason,
    ) {}
}
