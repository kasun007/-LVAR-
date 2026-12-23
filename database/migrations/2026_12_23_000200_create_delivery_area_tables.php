<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Districts, cities and delivery rates (CHK-2, CHK-3). Sri Lanka only.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('districts', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('province');
            $table->timestamps();
        });

        Schema::create('cities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('district_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('postal_code', 5)->nullable();
            $table->timestamps();

            $table->unique(['district_id', 'name']);
        });

        Schema::create('shipping_rates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('district_id')->constrained()->cascadeOnDelete();
            $table->string('method', 32);
            $table->unsignedInteger('price_lkr');
            $table->unsignedSmallInteger('min_days');
            $table->unsignedSmallInteger('max_days');
            $table->timestamps();

            $table->unique(['district_id', 'method']);
        });

        // PostgreSQL has no unsigned integers, so the rules are written out.
        DB::statement('ALTER TABLE shipping_rates ADD CONSTRAINT shipping_rates_price_lkr_check CHECK (price_lkr >= 0)');
        DB::statement('ALTER TABLE shipping_rates ADD CONSTRAINT shipping_rates_days_check CHECK (min_days >= 0 AND max_days >= min_days)');
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_rates');
        Schema::dropIfExists('cities');
        Schema::dropIfExists('districts');
    }
};
