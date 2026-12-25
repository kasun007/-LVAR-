<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Orders, their lines, payments and status history (DESIGN section 4).
| Names, prices and the address are copied onto the order when it is
| placed, so later edits never change a past order (ADM-5).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 16)->nullable()->after('email');
            $table->string('role', 16)->default('customer')->after('password');
        });

        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('customer', 'admin'))");

        Schema::create('addresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 16);
            $table->string('line_1');
            $table->string('line_2')->nullable();
            $table->foreignId('district_id')->constrained()->restrictOnDelete();
            $table->foreignId('city_id')->constrained()->restrictOnDelete();
            $table->timestamps();
        });

        // Order numbers read LF-1001, LF-1002… from their own sequence.
        DB::statement('CREATE SEQUENCE order_number_seq START 1001');

        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('number', 16)->unique();
            $table->uuid('checkout_key')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('access_token', 64);
            $table->string('status', 24);
            $table->string('email');
            $table->string('phone', 16);
            $table->string('name');
            $table->string('line_1');
            $table->string('line_2')->nullable();
            $table->string('district');
            $table->string('city');
            $table->string('shipping_method', 32);
            $table->unsignedInteger('subtotal_lkr');
            $table->unsignedInteger('shipping_lkr');
            $table->unsignedInteger('total_lkr');
            $table->string('payment_method', 32);
            $table->timestamp('placed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('user_id');
        });

        // Owned by the column, so dropping the table drops the sequence too.
        DB::statement('ALTER SEQUENCE order_number_seq OWNED BY orders.number');
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (status IN ('payment_pending', 'placed', 'confirmed', 'packed', 'shipped', 'delivered', 'cancelled', 'returned'))");
        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_money_check CHECK (subtotal_lkr >= 0 AND shipping_lkr >= 0 AND total_lkr = subtotal_lkr + shipping_lkr)');

        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('colour');
            $table->string('size', 16);
            $table->string('sku', 64);
            $table->unsignedInteger('unit_price_lkr');
            $table->unsignedInteger('quantity');
            $table->timestamps();
        });

        DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_check CHECK (unit_price_lkr >= 0 AND quantity > 0)');

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('gateway', 32);
            $table->string('gateway_reference', 64)->nullable();
            $table->unsignedInteger('amount_lkr');
            $table->string('status', 16)->default('pending');
            $table->json('raw_payload')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'gateway_reference']);
        });

        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_status_check CHECK (status IN ('pending', 'paid', 'failed', 'cancelled', 'charged_back', 'needs_review'))");

        Schema::create('order_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        // Status history is never edited or deleted (DESIGN section 4).
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION order_events_are_permanent() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'order_events rows are never changed or deleted';
            END;
            $$ LANGUAGE plpgsql
            SQL);
        DB::statement('CREATE TRIGGER order_events_permanent BEFORE UPDATE OR DELETE ON order_events FOR EACH ROW EXECUTE FUNCTION order_events_are_permanent()');
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS order_events_permanent ON order_events');
        DB::statement('DROP FUNCTION IF EXISTS order_events_are_permanent()');
        Schema::dropIfExists('order_events');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        DB::statement('DROP SEQUENCE IF EXISTS order_number_seq');
        Schema::dropIfExists('addresses');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['phone', 'role']);
        });
    }
};
