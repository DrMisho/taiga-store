<?php

namespace Tests\Feature\Concurrency;

use App\Enums\ApplicationStatus;
use App\Enums\OrderStatus;
use App\Enums\TaxonomyType;
use App\Models\CartItem;
use App\Models\CheckoutGroup;
use App\Models\CheckoutIdempotencyKey;
use App\Models\Governorate;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\PromotionBanner;
use App\Models\Store;
use App\Models\StoreApplication;
use App\Models\StoreOrder;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionRequest;
use App\Models\Tag;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\MerchantOnboardingService;
use App\Services\OrderTransitionService;
use App\Services\PromotionBannerService;
use App\Services\SubscriptionService;
use App\Services\TaxonomyService;
use Database\Factories\PlaceholderImage;
use Illuminate\Support\Str;
use Tests\Concerns\RunsConcurrently;
use Tests\Concerns\UsesCommittedData;
use Tests\TestCase;

/**
 * Real race conditions: every scenario runs in several separate PHP processes
 * that hit MySQL at the same instant. Rows are committed (no wrapping
 * transaction), so the tables are truncated after each test instead of rolled
 * back. Tasks are static closures because they are shipped to the workers.
 */
class RaceConditionTest extends TestCase
{
    use RunsConcurrently;
    use UsesCommittedData;

    private const WORKERS = 6;

    /** STORE-003: a double click on "confirm cash", or two administrators at once. */
    public function test_simultaneous_cash_confirmations_create_one_store_and_one_period(): void
    {
        config()->set('marketplace.subscriptions_enabled', true);

        SubscriptionPlan::factory()->create();
        $application = StoreApplication::factory()->create();
        $admin = $this->admin();
        app(MerchantOnboardingService::class)->approve($application, $admin);
        $requestId = SubscriptionRequest::query()->sole()->id;

        $results = $this->runConcurrently(self::WORKERS, static fn (): int => app(SubscriptionService::class)
            ->confirmCash(SubscriptionRequest::query()->findOrFail($requestId), $admin, '150000.00')
            ->store_id);

        $this->assertSame([], $this->failures($results));
        $this->assertSame(1, Store::query()->count());
        $this->assertSame(1, Subscription::query()->count());
        $this->assertSame([Store::query()->sole()->id], array_values(array_unique($this->successes($results))));
        $this->assertSame(ApplicationStatus::Activated, $application->refresh()->status);
    }

    /** CHECK-004: the app retries a checkout whose answer was lost. */
    public function test_simultaneous_checkouts_with_one_idempotency_key_create_one_order(): void
    {
        $buyer = $this->buyer();
        $productX = $this->productIn($this->merchantStore());
        $productY = $this->productIn($this->merchantStore());
        $payload = $this->checkoutPayload([$productX->id => 3, $productY->id => 2]);
        $key = (string) Str::uuid();

        $results = $this->runConcurrently(self::WORKERS, static fn (): int => app(CheckoutService::class)->checkout($buyer, $payload, $key)->id);

        $this->assertSame([], $this->failures($results));
        $this->assertSame(1, CheckoutGroup::query()->count());
        $this->assertSame(2, StoreOrder::query()->count());
        $this->assertSame(2, OrderItem::query()->count());
        $this->assertSame(1, CheckoutIdempotencyKey::query()->count());
        $this->assertSame([CheckoutGroup::query()->sole()->id], array_values(array_unique($this->successes($results))));
    }

    public function test_simultaneous_checkouts_of_the_same_cart_place_it_only_once(): void
    {
        $buyer = $this->buyer();
        $product = $this->productIn($this->merchantStore());
        app(CartService::class)->add($buyer, $product->id, 2);

        $payload = [
            'source' => CheckoutService::SOURCE_CART,
            'expected_prices' => [['product_id' => $product->id, 'unit_price' => $product->effective_price]],
        ];

        // Different keys: these are genuinely separate attempts on one cart.
        $results = $this->runConcurrently(self::WORKERS, static fn (): int => app(CheckoutService::class)->checkout($buyer, $payload, (string) Str::uuid())->id);

        $this->assertCount(1, $this->successes($results), 'Exactly one attempt may turn the cart into an order.');
        $this->assertSame(1, CheckoutGroup::query()->count());
        $this->assertSame(1, OrderItem::query()->count());
        $this->assertSame(2, OrderItem::query()->sole()->quantity);
        $this->assertSame(0, CartItem::query()->count());
    }

    public function test_many_buyers_checking_out_the_same_products_do_not_block_or_deadlock(): void
    {
        $productX = $this->productIn($this->merchantStore());
        $productY = $this->productIn($this->merchantStore());
        $buyers = User::factory()->count(self::WORKERS)->create();
        $payload = $this->checkoutPayload([$productX->id => 1, $productY->id => 1]);

        $results = $this->runConcurrently(self::WORKERS, static fn (int $worker): int => app(CheckoutService::class)
            ->checkout($buyers[$worker], $payload, (string) Str::uuid())->id);

        $this->assertSame([], $this->failures($results));
        $this->assertSame(self::WORKERS, CheckoutGroup::query()->count());
        $this->assertSame(self::WORKERS * 2, StoreOrder::query()->count());
    }

    /** CAT-002 */
    public function test_merchants_creating_the_same_tag_at_once_get_one_global_tag(): void
    {
        $merchants = User::factory()->merchant()->count(self::WORKERS)->create();
        // The same name as different merchants would type it.
        $spellings = ['عروض الصيف', ' عروض  الصيف ', 'عُروض الصيف', 'عروض الصيف', 'عـروض الصيف', 'عروض الصيف'];

        $results = $this->runConcurrently(self::WORKERS, static fn (int $worker): int => app(TaxonomyService::class)
            ->findOrCreate(TaxonomyType::Tag, $spellings[$worker], $merchants[$worker])->id);

        $this->assertSame([], $this->failures($results));
        $this->assertSame(1, Tag::query()->count());
        $this->assertSame([Tag::query()->sole()->id], array_values(array_unique($this->successes($results))));
    }

    /** BAN-001 */
    public function test_simultaneous_banner_uploads_cannot_exceed_three_active_banners(): void
    {
        $store = $this->merchantStore();
        $product = $this->productIn($store);
        PromotionBanner::factory()->forProduct($product)->count(2)->create();

        $results = $this->runConcurrently(self::WORKERS, static fn (): int => app(PromotionBannerService::class)
            ->create($store, $product, PlaceholderImage::upload('banner.png', 1200, 500))->id);

        $this->assertCount(1, $this->successes($results));
        $this->assertSame(['BANNER_LIMIT_REACHED'], array_values(array_unique($this->failures($results))));
        $this->assertSame(3, $store->banners()->where('is_active', true)->count());
        $this->assertSame(3, $store->banners()->count());
    }

    public function test_simultaneous_reactivations_cannot_exceed_three_active_banners(): void
    {
        $store = $this->merchantStore();
        $product = $this->productIn($store);
        PromotionBanner::factory()->forProduct($product)->count(2)->create();
        $inactive = PromotionBanner::factory()->forProduct($product)->count(self::WORKERS)->create(['is_active' => false])->modelKeys();

        $results = $this->runConcurrently(self::WORKERS, static function (int $worker) use ($inactive): bool {
            app(PromotionBannerService::class)->setActive(PromotionBanner::query()->findOrFail($inactive[$worker]), true);

            return true;
        });

        $this->assertSame(array_fill(0, self::WORKERS - 1, 'BANNER_LIMIT_REACHED'), $this->failures($results));
        $this->assertCount(1, $this->successes($results));
        $this->assertSame(3, $store->banners()->where('is_active', true)->count());
    }

    public function test_simultaneous_cart_additions_are_summed_and_capped(): void
    {
        $buyer = $this->buyer();
        $product = $this->productIn($this->merchantStore());

        $results = $this->runConcurrently(self::WORKERS, static fn (): int => app(CartService::class)->add($buyer, $product->id, 3)->id);

        $this->assertSame([], $this->failures($results));
        $this->assertSame(1, CartItem::query()->count(), 'One line per product, however many requests raced.');
        $this->assertSame(self::WORKERS * 3, CartItem::query()->sole()->quantity);

        $this->runConcurrently(self::WORKERS, static fn (): int => app(CartService::class)->add($buyer, $product->id, 60)->id);

        $this->assertSame(99, CartItem::query()->sole()->quantity);
    }

    /** CHECK-007: the merchant confirms while the buyer cancels. */
    public function test_a_confirmation_racing_a_cancellation_has_exactly_one_winner(): void
    {
        $store = $this->merchantStore();
        $merchant = $store->owner()->firstOrFail();
        $buyer = $this->buyer();
        $orderId = $this->placeOrder($buyer, [$this->productIn($store)->id => 1])->storeOrders->first()->id;

        // Workers alternate: merchant confirms, buyer cancels. Both moves are legal from "pending".
        $results = $this->runConcurrently(self::WORKERS, static function (int $worker) use ($orderId, $merchant, $buyer): string {
            [$actor, $target] = $worker % 2 === 0 ? [$merchant, OrderStatus::Confirmed] : [$buyer, OrderStatus::Cancelled];

            return app(OrderTransitionService::class)
                ->transition(StoreOrder::query()->findOrFail($orderId), $target, $actor)
                ->status->value;
        });

        $order = StoreOrder::query()->findOrFail($orderId);
        $winners = $this->successes($results);

        // If the confirmation won, nobody may cancel afterwards as a buyer; if the
        // cancellation won, the order is final. Either way: one transition only.
        $this->assertCount(1, $winners);
        $this->assertSame($order->status->value, $winners[0]);
        $this->assertSame(2, OrderStatusHistory::query()->where('store_order_id', $orderId)->count(), 'The initial entry plus one transition.');
        $this->assertSame($order->status === OrderStatus::Cancelled, $order->cancelled_at !== null);
        $this->assertSame($order->status === OrderStatus::Confirmed, $order->confirmed_at !== null);
    }

    /** STORE-005 */
    public function test_simultaneous_renewal_requests_leave_one_open_request(): void
    {
        config()->set('marketplace.subscriptions_enabled', true);

        SubscriptionPlan::factory()->create();
        $store = $this->merchantStore();

        $results = $this->runConcurrently(self::WORKERS, static fn (): int => app(SubscriptionService::class)->requestRenewal($store)->id);

        $this->assertCount(1, $this->successes($results));
        $this->assertSame(['RENEWAL_ALREADY_REQUESTED'], array_values(array_unique($this->failures($results))));
        $this->assertSame(1, SubscriptionRequest::query()->count());
    }

    /** STORE-001 */
    public function test_simultaneous_store_applications_leave_one_open_application(): void
    {
        $merchant = User::factory()->merchant()->create();
        $data = [
            'name' => 'متجر الشام', 'description' => null, 'phone' => '0111234567',
            'governorate_id' => Governorate::factory()->create()->id, 'city' => 'دمشق', 'address_line' => 'شارع الحمرا',
        ];

        $results = $this->runConcurrently(self::WORKERS, static fn (): int => app(MerchantOnboardingService::class)->submit($merchant, $data)->id);

        $this->assertCount(1, $this->successes($results));
        $this->assertSame(['APPLICATION_EXISTS'], array_values(array_unique($this->failures($results))));
        $this->assertSame(1, StoreApplication::query()->count());
    }

    public function test_approving_and_rejecting_an_application_at_once_cannot_both_succeed(): void
    {
        config()->set('marketplace.subscriptions_enabled', true);

        SubscriptionPlan::factory()->create();
        $application = StoreApplication::factory()->create();
        $admin = $this->admin();

        $results = $this->runConcurrently(self::WORKERS, static function (int $worker) use ($application, $admin): string {
            $onboarding = app(MerchantOnboardingService::class);

            return ($worker % 2 === 0
                ? $onboarding->approve($application, $admin)
                : $onboarding->reject($application, $admin, 'بيانات غير مكتملة'))->status->value;
        });

        $application->refresh();
        $openRequests = SubscriptionRequest::query()->awaitingCash()->count();

        $this->assertNotSame(ApplicationStatus::PendingReview, $application->status);
        // Approved (possibly rejected afterwards, which is legal) or rejected straight away,
        // but never an open cash request left behind for a rejected application.
        $this->assertSame($application->status === ApplicationStatus::ApprovedAwaitingPayment ? 1 : 0, $openRequests);
        $this->assertLessThanOrEqual(1, SubscriptionRequest::query()->count());
        $this->assertContains('approved_awaiting_payment', [...$this->successes($results), 'approved_awaiting_payment']);
    }

    public function test_approving_and_rejecting_an_application_in_free_mode_has_exactly_one_winner(): void
    {
        config()->set('marketplace.subscriptions_enabled', false);

        $application = StoreApplication::factory()->create();
        $admin = $this->admin();

        $results = $this->runConcurrently(self::WORKERS, static function (int $worker) use ($application, $admin): string {
            $onboarding = app(MerchantOnboardingService::class);

            return ($worker % 2 === 0
                ? $onboarding->approve($application, $admin)
                : $onboarding->reject($application, $admin, 'بيانات غير مكتملة'))->status->value;
        });

        $application->refresh();
        $winners = $this->successes($results);

        $this->assertCount(1, $winners);
        $this->assertSame($application->status->value, $winners[0]);
        $this->assertSame($application->status === ApplicationStatus::Activated ? 1 : 0, Store::query()->count());
        $this->assertSame(0, SubscriptionRequest::query()->count());
    }
}
