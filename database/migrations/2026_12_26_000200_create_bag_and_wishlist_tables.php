<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| The bag and wishlist live in the database for everyone, so they survive
| a closed browser (BAG-5). Visitors are known by a guest token from a
| cookie; signed-in shoppers by their account (DESIGN section 5).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bags', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->string('guest_token', 64)->nullable()->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE bags ADD CONSTRAINT bags_owner_check CHECK (user_id IS NOT NULL OR guest_token IS NOT NULL)');

        Schema::create('bag_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bag_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();

            $table->unique(['bag_id', 'product_variant_id']);
        });

        DB::statement('ALTER TABLE bag_items ADD CONSTRAINT bag_items_quantity_check CHECK (quantity > 0)');

        Schema::create('wishlist_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('guest_token', 64)->nullable()->index();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE wishlist_items ADD CONSTRAINT wishlist_items_owner_check CHECK (user_id IS NOT NULL OR guest_token IS NOT NULL)');
        // One row per owner and product, for accounts and for guests.
        DB::statement('CREATE UNIQUE INDEX wishlist_items_user_product_unique ON wishlist_items (user_id, product_id) WHERE user_id IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX wishlist_items_guest_product_unique ON wishlist_items (guest_token, product_id) WHERE user_id IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlist_items');
        Schema::dropIfExists('bag_items');
        Schema::dropIfExists('bags');
    }
};
