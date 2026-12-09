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
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('quantity');
            $table->datetimes();

            // BR-031: one row per product; also makes add-to-cart an atomic upsert.
            $table->unique(['buyer_id', 'product_id']);
        });

        // Order codes (CG-000101 / SO-000201) are derived from the id, so no code
        // column or extra unique index is needed on these high-volume tables.
        Schema::create('checkout_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->decimal('total_amount', 17, 2);
            $table->char('currency', 3);
            $table->datetimes();
        });

        Schema::create('store_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checkout_group_id')->constrained()->restrictOnDelete();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->string('buyer_name_snapshot', 120);
            $table->string('buyer_phone_snapshot', 20);
            $table->foreignId('buyer_governorate_id')->nullable()->constrained('governorates')->restrictOnDelete();
            $table->string('buyer_note', 500)->nullable();
            $table->decimal('total_amount', 17, 2);
            $table->char('currency', 3);
            $table->string('status', 20)->default('pending');
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('processing_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->datetimes();

            // InnoDB appends the PK to every secondary index, so each of these
            // returns "newest first" pages as a range scan with no filesort:
            // merchant list, merchant list filtered by status, admin list by status.
            $table->index('store_id');
            $table->index(['store_id', 'status']);
            $table->index(['status', 'id']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_order_id')->constrained()->cascadeOnDelete();
            // Snapshots keep the order readable even if the product is later removed.
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_title_snapshot', 180);
            $table->string('product_type_snapshot', 20);
            $table->unsignedTinyInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('line_total', 15, 2);
            $table->datetimes();
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->string('note', 500)->nullable();
            $table->dateTime('created_at');
        });

        Schema::create('checkout_idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->string('idempotency_key', 64)->charset('ascii')->collation('ascii_bin');
            $table->char('request_hash', 64)->charset('ascii')->collation('ascii_bin');
            $table->foreignId('checkout_group_id')->nullable()->constrained()->cascadeOnDelete();
            $table->dateTime('created_at');

            // BR-035: the insert of this row is what serialises concurrent retries.
            $table->unique(['buyer_id', 'idempotency_key']);
            // Daily pruning of expired keys.
            $table->index('created_at');
        });

        DB::statement('ALTER TABLE cart_items ADD CONSTRAINT cart_items_quantity_check CHECK (quantity BETWEEN 1 AND 99)');
        DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_totals_check CHECK (quantity BETWEEN 1 AND 99 AND unit_price > 0 AND line_total = quantity * unit_price)');
        DB::statement('ALTER TABLE store_orders ADD CONSTRAINT store_orders_total_check CHECK (total_amount > 0)');
        DB::statement('ALTER TABLE checkout_groups ADD CONSTRAINT checkout_groups_total_check CHECK (total_amount > 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('checkout_idempotency_keys');
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('store_orders');
        Schema::dropIfExists('checkout_groups');
        Schema::dropIfExists('cart_items');
    }
};
