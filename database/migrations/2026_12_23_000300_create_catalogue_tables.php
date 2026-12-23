<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| The catalogue (DESIGN section 4): categories, colours, products, their
| images and variants, and curated collections.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });

        Schema::create('colours', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->char('hex', 7);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description');
            $table->text('information')->nullable();
            $table->text('fabric')->nullable();
            $table->text('care')->nullable();
            $table->unsignedInteger('price_lkr');
            $table->string('label', 16)->nullable();
            $table->string('status', 16)->default('draft');
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sold_count')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'published_at']);
            $table->index(['category_id', 'status']);
        });

        DB::statement('CREATE INDEX products_name_trgm_index ON products USING gin (name gin_trgm_ops)');
        DB::statement('ALTER TABLE products ADD CONSTRAINT products_price_lkr_check CHECK (price_lkr >= 0)');
        DB::statement('ALTER TABLE products ADD CONSTRAINT products_sold_count_check CHECK (sold_count >= 0)');
        DB::statement("ALTER TABLE products ADD CONSTRAINT products_label_check CHECK (label IS NULL OR label IN ('new', 'bestseller'))");
        DB::statement("ALTER TABLE products ADD CONSTRAINT products_status_check CHECK (status IN ('draft', 'published', 'archived'))");

        Schema::create('product_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('colour_id')->nullable()->constrained()->nullOnDelete();
            $table->string('path');
            $table->string('view', 8);
            $table->string('alt')->default('');
            $table->unsignedInteger('position')->default(0);
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            // Widths of the WebP copies made so far; empty until the job runs.
            $table->json('variant_widths')->default('[]');
            $table->timestamps();

            $table->index(['product_id', 'position']);
        });

        DB::statement("ALTER TABLE product_images ADD CONSTRAINT product_images_view_check CHECK (view IN ('front', 'back', 'detail'))");

        Schema::create('product_variants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('colour_id')->constrained()->restrictOnDelete();
            $table->string('size', 16);
            $table->string('sku', 64)->unique();
            $table->integer('stock')->default(0);
            $table->timestamps();

            // ADM-4: each colour and size pair is its own stock item.
            $table->unique(['product_id', 'colour_id', 'size']);
        });

        DB::statement('ALTER TABLE product_variants ADD CONSTRAINT product_variants_stock_check CHECK (stock >= 0)');

        Schema::create('collections', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('story')->nullable();
            $table->string('hero_path')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });

        Schema::create('collection_product', function (Blueprint $table): void {
            $table->foreignId('collection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);

            $table->primary(['collection_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_product');
        Schema::dropIfExists('collections');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('products');
        Schema::dropIfExists('colours');
        Schema::dropIfExists('categories');
    }
};
