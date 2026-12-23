<?php

declare(strict_types=1);

namespace App\Domain\Shipping\Methods;

final class ExpressDelivery extends RateTableMethod
{
    public function code(): string
    {
        return 'express';
    }

    public function label(): string
    {
        return 'Express delivery';
    }
}
