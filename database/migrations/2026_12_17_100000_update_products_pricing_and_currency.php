<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Replace the dual price/sale_price model with a single `price` + `currency`
     * (SYP or USD) model while keeping `effective_price` as a stored, indexed
     * SYP column so price sorting remains index-backed.
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE products DROP CONSTRAINT products_price_check');

        // Preserve any active discounted price as the product's single price.
        DB::statement('UPDATE products SET price = sale_price WHERE sale_price IS NOT NULL');

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['status', 'effective_price']);
            $table->dropIndex(['category_id', 'status', 'effective_price']);
            $table->dropColumn(['effective_price', 'sale_price']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('currency', 3)->default('SYP')->after('price');
            // Regular stored SYP column (updated on save and when exchange rate changes).
            $table->decimal('effective_price', 12, 2)->default(0)->after('currency');

            $table->index(['status', 'effective_price']);
            $table->index(['category_id', 'status', 'effective_price']);
            $table->index('currency');
        });

        DB::statement('UPDATE products SET effective_price = price');

        DB::statement("ALTER TABLE products ADD CONSTRAINT products_price_check CHECK (price > 0 AND effective_price > 0 AND currency IN ('SYP', 'USD'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE products DROP CONSTRAINT products_price_check');

        // Convert USD products back to SYP before dropping currency.
        DB::statement("UPDATE products SET price = effective_price WHERE currency = 'USD'");

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['status', 'effective_price']);
            $table->dropIndex(['category_id', 'status', 'effective_price']);
            $table->dropIndex(['currency']);
            $table->dropColumn(['currency', 'effective_price']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->decimal('sale_price', 12, 2)->nullable()->after('price');
            $table->decimal('effective_price', 12, 2)->storedAs('COALESCE(sale_price, price)')->after('sale_price');

            $table->index(['status', 'effective_price']);
            $table->index(['category_id', 'status', 'effective_price']);
        });

        DB::statement('ALTER TABLE products ADD CONSTRAINT products_price_check CHECK (price > 0 AND (sale_price IS NULL OR (sale_price > 0 AND sale_price < price)))');
    }
};
