<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\District;
use App\Models\ShippingRate;
use Illuminate\Database\Seeder;

/**
 * Delivery charges and times until the client confirms them
 * (REQUIREMENTS section 10): standard LKR 450 in 2 to 4 working days
 * everywhere, express LKR 950 next working day in Colombo district only.
 */
class ShippingRateSeeder extends Seeder
{
    public function run(): void
    {
        foreach (District::query()->get() as $district) {
            $this->rate($district, 'standard', price: 450, minDays: 2, maxDays: 4);

            if ($district->name === 'Colombo') {
                $this->rate($district, 'express', price: 950, minDays: 1, maxDays: 1);
            }
        }
    }

    private function rate(District $district, string $method, int $price, int $minDays, int $maxDays): void
    {
        $rate = ShippingRate::query()->firstOrNew(['district_id' => $district->id, 'method' => $method]);

        // price_lkr is never mass assignable.
        $rate->forceFill(['price_lkr' => $price, 'min_days' => $minDays, 'max_days' => $maxDays])->save();
    }
}
