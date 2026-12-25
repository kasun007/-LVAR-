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
            PageSeeder::class,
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

        // More customers for the admin screens (ADM-10), named plainly so
        // no real person's details appear in sample data.
        foreach (range('A', 'F') as $letter) {
            User::query()->firstOrCreate(
                ['email' => 'customer.'.strtolower($letter).'@example.com'],
                ['name' => "Sample customer {$letter}", 'password' => 'password'],
            );
        }

        // A local admin. In production, use php artisan store:make-admin.
        User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'Store admin', 'password' => 'password'],
        )->forceFill(['role' => \App\Domain\Accounts\Enums\UserRole::Admin])->save();

        $this->call(SampleOrderSeeder::class);
    }
}
