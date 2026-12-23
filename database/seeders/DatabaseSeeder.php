<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Reference data the store needs everywhere, production included.
        $this->call([
            DistrictSeeder::class,
            ShippingRateSeeder::class,
        ]);

        if (app()->isProduction()) {
            return;
        }

        // Local and staging only: placeholder products and a sample customer.
        $this->call(CatalogueSeeder::class);

        User::query()->firstOrCreate(
            ['email' => 'customer@example.com'],
            ['name' => 'Sample Customer', 'password' => 'password'],
        );
    }
}
