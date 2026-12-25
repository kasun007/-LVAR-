<?php

declare(strict_types=1);

namespace App\Domain\Orders\Exceptions;

use App\Domain\Orders\Enums\OrderStatus;
use DomainException;

/** The state machine refuses this change (DESIGN section 3). */
final class InvalidTransition extends DomainException
{
    public static function between(OrderStatus $from, OrderStatus $to): self
    {
        return new self("An order that is {$from->label()} cannot become {$to->label()}.");
    }
}
