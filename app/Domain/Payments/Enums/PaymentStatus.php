<?php

declare(strict_types=1);

namespace App\Domain\Payments\Enums;

/**
 * Where a payment stands (DESIGN section 4). Only a verified message from
 * the gateway can make a payment Paid.
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case ChargedBack = 'charged_back';
    case NeedsReview = 'needs_review';

    /** Whether the shopper may try paying again (DESIGN section 5). */
    public function allowsRetry(): bool
    {
        return $this === self::Failed || $this === self::Cancelled;
    }
}
