<?php

declare(strict_types=1);

namespace App\Domain\Shipping\Methods;

final class StandardDelivery extends RateTableMethod
{
    public function code(): string
    {
        return 'standard';
    }

    public function label(): string
    {
        return 'Standard delivery';
    }
}
