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
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            // BR-001: one store per merchant, enforced by the database.
            $table->foreignId('owner_user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('description', 1000)->nullable();
            $table->string('phone', 20);
            $table->string('logo_path')->nullable();
            $table->foreignId('governorate_id')->constrained()->restrictOnDelete();
            $table->string('city', 80);
            $table->string('address_line', 255);
            $table->string('status', 20)->default('active');
            $table->dateTime('activated_at');
            // Denormalised MAX(subscriptions.ends_at). Maintained only by SubscriptionService
            // inside the confirming transaction; validity is still compared against "now" live.
            $table->dateTime('subscription_ends_at')->nullable();
            $table->datetimes();

            // Public visibility check and the admin "expiring soon / expired" lists.
            $table->index(['status', 'subscription_ends_at']);
            // Public store listing by governorate (also backs the governorate FK).
            $table->index(['governorate_id', 'status']);
        });

        Schema::create('store_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_user_id')->constrained('users')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('description', 1000)->nullable();
            $table->string('phone', 20);
            $table->string('logo_path')->nullable();
            $table->foreignId('governorate_id')->constrained()->restrictOnDelete();
            $table->string('city', 80);
            $table->string('address_line', 255);
            $table->string('status', 30)->default('pending_review');
            $table->string('rejection_reason', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->datetimes();

            // MySQL has no partial unique indexes: a generated column that is NULL for
            // rejected rows gives "at most one non-rejected application per merchant".
            $table->unsignedBigInteger('open_merchant_id')->nullable()
                ->storedAs("CASE WHEN status <> 'rejected' THEN merchant_user_id END");
            $table->unique('open_merchant_id');

            $table->index(['status', 'created_at']);
        });

        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->unsignedTinyInteger('duration_months')->default(1);
            $table->decimal('price', 12, 2);
            $table->char('currency', 3);
            $table->boolean('is_active')->default(true);
            $table->datetimes();
        });

        Schema::create('subscription_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_application_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('store_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $table->string('type', 20);
            $table->decimal('quoted_amount', 12, 2);
            $table->char('currency', 3);
            $table->string('status', 20)->default('awaiting_cash');
            $table->decimal('confirmed_amount', 12, 2)->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('confirmed_at')->nullable();
            $table->string('cash_reference', 100)->nullable();
            $table->string('notes', 500)->nullable();
            $table->datetimes();

            // At most one unresolved cash request per store and per application.
            $table->unsignedBigInteger('open_store_id')->nullable()
                ->storedAs("CASE WHEN status = 'awaiting_cash' THEN store_id END");
            $table->unsignedBigInteger('open_application_id')->nullable()
                ->storedAs("CASE WHEN status = 'awaiting_cash' THEN store_application_id END");
            $table->unique('open_store_id');
            $table->unique('open_application_id');

            // Admin queue: awaiting cash by type, oldest first.
            $table->index(['status', 'type', 'created_at']);
            // Confirmed cash receipts summed over a period (covering index).
            $table->index(['status', 'confirmed_at', 'confirmed_amount'], 'subscription_requests_receipts_index');
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            // One period per confirmed request: a duplicate confirmation cannot create a second one.
            $table->foreignId('subscription_request_id')->unique()->constrained()->restrictOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->datetimes();

            // Two periods of one store can never start at the same instant.
            $table->unique(['store_id', 'starts_at']);
            $table->index(['store_id', 'ends_at']);
        });

        DB::statement('ALTER TABLE subscription_plans ADD CONSTRAINT subscription_plans_price_check CHECK (price >= 0 AND duration_months >= 1)');
        DB::statement('ALTER TABLE subscription_requests ADD CONSTRAINT subscription_requests_amount_check CHECK (quoted_amount > 0 AND (confirmed_amount IS NULL OR confirmed_amount > 0))');
        DB::statement("ALTER TABLE subscription_requests ADD CONSTRAINT subscription_requests_subject_check CHECK ((type = 'initial' AND store_application_id IS NOT NULL) OR (type = 'renewal' AND store_id IS NOT NULL))");
        DB::statement('ALTER TABLE subscriptions ADD CONSTRAINT subscriptions_period_check CHECK (ends_at > starts_at)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('subscription_requests');
        Schema::dropIfExists('subscription_plans');
        Schema::dropIfExists('store_applications');
        Schema::dropIfExists('stores');
    }
};
