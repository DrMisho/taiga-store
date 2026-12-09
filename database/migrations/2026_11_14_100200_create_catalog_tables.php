<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Categories and tags are globally shared and structurally identical.
        foreach (['categories', 'tags'] as $taxonomyTable) {
            Schema::create($taxonomyTable, function (Blueprint $table) {
                $table->id();
                $table->string('name', 80);
                // Binary collation: uniqueness is exactly what TaxonomyNormalizer produces,
                // so concurrent creation of the same name collapses to one row (BR-022).
                $table->string('normalized_name', 80)->collation('utf8mb4_bin')->unique();
                $table->string('slug', 120)->unique();
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->datetimes();

                $table->index(['is_active', 'name']);
            });
        }

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('title', 180);
            $table->string('slug', 200);
            $table->string('sku', 64)->nullable();
            $table->string('type', 20);
            $table->string('short_description', 500);
            $table->text('description');
            $table->decimal('price', 12, 2);
            $table->decimal('sale_price', 12, 2)->nullable();
            // Stored so that price sorting is index-backed instead of a filesort on an expression.
            $table->decimal('effective_price', 12, 2)->storedAs('COALESCE(sale_price, price)');
            $table->string('main_image_path');
            $table->string('status', 20)->default('active');
            $table->json('specifications')->nullable();
            $table->datetimes();
            $table->softDeletesDatetime();

            $table->unique(['store_id', 'slug']);
            $table->unique(['store_id', 'sku']);

            // Each index maps to one catalogue query and was checked with EXPLAIN on
            // 500k products (decisions/02-database-and-performance.md). InnoDB appends
            // the primary key to every index, and `deleted_at IS NULL` is an equality,
            // so all of them also return rows "newest first" without sorting.
            $table->index(['status', 'deleted_at']);                       // global list, index-only counts
            $table->index(['status', 'effective_price']);                  // global price sort
            // One store index on purpose: with two overlapping ones MariaDB intersects
            // them and sorts the result (82 ms instead of 6 ms on a 9k-product store).
            $table->index(['store_id', 'deleted_at', 'status']);           // a store's public page, the merchant's list
            $table->index(['category_id', 'status']);                      // a category, newest first
            $table->index(['category_id', 'status', 'effective_price']);   // a category, by price

            // Buyer keyword search (q) without full table scans. Words shorter than the
            // FULLTEXT minimum token size fall back to a "title starts with" range scan.
            $table->fullText(['title', 'short_description']);
            $table->index(['status', 'title']);
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->datetimes();

            $table->index(['product_id', 'sort_order']);
        });

        Schema::create('product_tag', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->restrictOnDelete();

            $table->primary(['product_id', 'tag_id']);
            // Reverse lookup for the tag filter.
            $table->index(['tag_id', 'product_id']);
        });

        Schema::create('promotion_banners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('image_path');
            $table->boolean('is_active')->default(true);
            $table->boolean('disabled_by_admin')->default(false);
            $table->datetimes();

            // Per-store active count (BR-050) and the public home feed.
            $table->index(['store_id', 'is_active']);
            $table->index(['is_active', 'disabled_by_admin', 'id']);
        });

        DB::statement('ALTER TABLE products ADD CONSTRAINT products_price_check CHECK (price > 0 AND (sale_price IS NULL OR (sale_price > 0 AND sale_price < price)))');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('promotion_banners');
        Schema::dropIfExists('product_tag');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('products');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('categories');
    }
};
