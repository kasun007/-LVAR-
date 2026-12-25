<?php

declare(strict_types=1);

namespace App\Domain\Orders\Exceptions;

use DomainException;

/** Some pieces sold out or left the store while the shopper checked out. */
final class BagNoLongerAvailable extends DomainException
{
    /** @param  list<string>  $items  names, with colour and size */
    public function __construct(public readonly array $items)
    {
        parent::__construct(sprintf(
            '%s %s no longer available. Remove %s from your bag to continue.',
            implode(', ', $items),
            count($items) === 1 ? 'is' : 'are',
            count($items) === 1 ? 'it' : 'them',
        ));
    }
}
