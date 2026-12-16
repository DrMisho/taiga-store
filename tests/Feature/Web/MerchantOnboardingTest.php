<?php

namespace Tests\Feature\Web;

use App\Enums\ApplicationStatus;
use App\Enums\StoreStatus;
use App\Enums\SubscriptionRequestStatus;
use App\Enums\SubscriptionRequestType;
use App\Models\AdminAuditLog;
use App\Models\Governorate;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreApplication;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionRequest;
use App\Models\User;
use App\Services\MerchantOnboardingService;
use Database\Factories\PlaceholderImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MerchantOnboardingTest extends TestCase
{
    use RefreshDatabase;

    /** STORE-001 */
    public function test_a_merchant_without_a_store_applies_once_and_cannot_reach_store_screens(): void
    {
        $merchant = User::factory()->merchant()->create();
        $this->actingAs($merchant);

        $this->get('/merchant')->assertRedirect(route('merchant.application.show'));
        $this->get('/merchant/products')->assertRedirect(route('merchant.application.show'));
        $this->get('/merchant/application')->assertOk()->assertSee('بيانات المتجر');

        $form = $this->applicationForm();

        $this->post('/merchant/application', [
            ...$form,
            'logo' => PlaceholderImage::upload('logo.png'),
            // None of these may be chosen by the applicant.
            'status' => 'activated', 'merchant_user_id' => 999, 'reviewed_by' => 1,
        ])->assertRedirect(route('merchant.application.show'))->assertSessionHas('success');

        $application = StoreApplication::query()->sole();

        $this->assertSame($merchant->id, $application->merchant_user_id);
        $this->assertSame(ApplicationStatus::PendingReview, $application->status);
        $this->assertNull($application->reviewed_by);
        Storage::disk('public')->assertExists($application->logo_path);

        // A second application while one is open is refused.
        $this->post('/merchant/application', $form)->assertSessionHas('error');
        $this->assertSame(1, StoreApplication::query()->count());
        $this->assertSame(0, Store::query()->count());

        $this->get('/merchant/application')->assertOk()->assertSee('طلبك قيد المراجعة');
    }

    /** STORE-002 */
    public function test_approval_needs_a_real_plan_price_and_opens_a_cash_request_without_activating(): void
    {
        config()->set('marketplace.subscriptions_enabled', true);

        $plan = SubscriptionPlan::factory()->unpriced()->create();
        $application = StoreApplication::factory()->create();
        $admin = $this->actingAsAdmin();

        $this->post("/admin/applications/{$application->id}/approve")->assertSessionHas('error');
        $this->assertSame(ApplicationStatus::PendingReview, $application->refresh()->status);

        $this->put('/admin/subscriptions/plan', ['price' => '-5'])->assertSessionHasErrors('price');
        $this->put('/admin/subscriptions/plan', ['price' => '150000'])->assertSessionHasNoErrors();
        $this->assertSame('150000.00', $plan->refresh()->price);

        $this->post("/admin/applications/{$application->id}/approve")->assertSessionHas('success');

        $application->refresh();
        $request = SubscriptionRequest::query()->sole();

        $this->assertSame(ApplicationStatus::ApprovedAwaitingPayment, $application->status);
        $this->assertSame($admin->id, $application->reviewed_by);
        $this->assertSame(SubscriptionRequestType::Initial, $request->type);
        $this->assertSame(SubscriptionRequestStatus::AwaitingCash, $request->status);
        $this->assertSame('150000.00', $request->quoted_amount);
        $this->assertSame(0, Store::query()->count(), 'Approval alone must not create the store.');
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'application.approved', 'actor_user_id' => $admin->id, 'entity_id' => $application->id]);

        // Approving twice is refused.
        $this->post("/admin/applications/{$application->id}/approve")->assertSessionHas('error');
        $this->assertSame(1, SubscriptionRequest::query()->count());

        $this->get("/admin/applications/{$application->id}")->assertOk()->assertSee($application->name);
    }

    /** STORE-003 */
    public function test_confirming_the_cash_activates_the_store_with_one_month_exactly_once(): void
    {
        config()->set('marketplace.subscriptions_enabled', true);
        $this->freezeSecond();

        SubscriptionPlan::factory()->create();
        $application = StoreApplication::factory()->create();
        $admin = $this->actingAsAdmin();
        app(MerchantOnboardingService::class)->approve($application, $admin);
        $request = SubscriptionRequest::query()->sole();

        $this->post("/admin/subscriptions/{$request->id}/confirm", ['confirmed_amount' => 'abc'])->assertSessionHasErrors('confirmed_amount');
        $this->assertSame(0, Store::query()->count());

        $confirm = ['confirmed_amount' => '150000', 'cash_reference' => 'R-1001'];
        $this->post("/admin/subscriptions/{$request->id}/confirm", $confirm)->assertSessionHas('success');
        // A double click or a repeated request changes nothing.
        $this->post("/admin/subscriptions/{$request->id}/confirm", $confirm)->assertSessionHasNoErrors();

        $store = Store::query()->sole();
        $period = Subscription::query()->sole();
        $request->refresh();

        $this->assertSame($application->merchant_user_id, $store->owner_user_id);
        $this->assertSame($application->name, $store->name);
        $this->assertSame(StoreStatus::Active, $store->status);
        $this->assertTrue($store->subscription_ends_at->equalTo(now()->addMonthNoOverflow()));
        $this->assertTrue($period->starts_at->equalTo(now()));
        $this->assertSame(ApplicationStatus::Activated, $application->refresh()->status);
        $this->assertSame(SubscriptionRequestStatus::Confirmed, $request->status);
        $this->assertSame($admin->id, $request->confirmed_by);
        $this->assertSame('R-1001', $request->cash_reference);
        $this->assertSame($store->id, $request->store_id);
        $this->assertSame(1, AdminAuditLog::query()->where('action', 'subscription.cash_confirmed')->count());

        // The merchant now has a working portal and is visible to buyers.
        $this->actingAs($store->owner()->firstOrFail());
        $this->get('/merchant')->assertOk()->assertSee($store->name);
        $this->get('/merchant/application')->assertRedirect(route('merchant.dashboard'));
        $this->getJson("/api/v1/stores/{$store->id}")->assertOk();
    }

    /** STORE-004 */
    public function test_rejection_needs_a_reason_which_the_merchant_sees_before_applying_again(): void
    {
        SubscriptionPlan::factory()->create();
        $application = StoreApplication::factory()->create();
        $merchant = $application->merchant()->firstOrFail();
        $this->actingAsAdmin();

        $this->post("/admin/applications/{$application->id}/reject", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->assertSame(ApplicationStatus::PendingReview, $application->refresh()->status);

        $this->post("/admin/applications/{$application->id}/reject", ['reason' => 'صورة الشعار غير واضحة والعنوان ناقص.'])
            ->assertSessionHas('success');
        $this->assertSame(ApplicationStatus::Rejected, $application->refresh()->status);

        // A rejected application cannot be approved afterwards.
        $this->post("/admin/applications/{$application->id}/approve")->assertSessionHas('error');
        $this->assertSame(0, SubscriptionRequest::query()->count());

        $this->actingAs($merchant);
        $this->get('/merchant/application')->assertOk()->assertSee('صورة الشعار غير واضحة والعنوان ناقص.');

        $this->post('/merchant/application', $this->applicationForm())->assertSessionHas('success');
        $this->assertSame(2, $merchant->storeApplications()->count());
    }

    public function test_rejecting_an_approved_application_cancels_its_cash_request(): void
    {
        config()->set('marketplace.subscriptions_enabled', true);

        SubscriptionPlan::factory()->create();
        $application = StoreApplication::factory()->create();
        $admin = $this->actingAsAdmin();
        app(MerchantOnboardingService::class)->approve($application, $admin);
        $request = SubscriptionRequest::query()->sole();

        $this->post("/admin/applications/{$application->id}/reject", ['reason' => 'لم يتم الدفع خلال المهلة.'])->assertSessionHas('success');

        $this->assertSame(SubscriptionRequestStatus::Rejected, $request->refresh()->status);

        // The cancelled request can no longer activate anything.
        $this->post("/admin/subscriptions/{$request->id}/confirm", ['confirmed_amount' => '150000'])->assertSessionHas('error');
        $this->assertSame(0, Store::query()->count());
    }

    /** STORE-005, STORE-006 */
    public function test_a_renewal_continues_an_active_subscription_and_restarts_a_lapsed_one(): void
    {
        config()->set('marketplace.subscriptions_enabled', true);
        $this->freezeSecond();
        SubscriptionPlan::factory()->create();

        $active = $this->merchantStore();
        $active->forceFill(['subscription_ends_at' => now()->addDays(10)])->save();
        $lapsed = $this->merchantStore('expired');

        foreach ([$active, $lapsed] as $store) {
            $this->actingAsMerchant($store);
            $this->get('/merchant/subscription')->assertOk();
            $this->post('/merchant/subscription/renew')->assertSessionHas('success');
            // Only one open renewal per store.
            $this->post('/merchant/subscription/renew')->assertSessionHas('error');
        }

        $this->assertSame(2, SubscriptionRequest::query()->where('type', SubscriptionRequestType::Renewal)->count());

        $this->actingAsAdmin();
        $this->get('/admin/subscriptions')->assertOk()->assertSee($active->name)->assertSee($lapsed->name);

        foreach (SubscriptionRequest::query()->get() as $request) {
            $this->post("/admin/subscriptions/{$request->id}/confirm", ['confirmed_amount' => '150000'])->assertSessionHas('success');
        }

        // Active: appended to the remaining days. Lapsed: starts at confirmation.
        $this->assertTrue($active->refresh()->subscription_ends_at->equalTo(now()->addDays(10)->addMonthNoOverflow()));
        $this->assertTrue($active->subscriptions()->sole()->starts_at->equalTo(now()->addDays(10)));
        $this->assertTrue($lapsed->refresh()->subscription_ends_at->equalTo(now()->addMonthNoOverflow()));
        $this->assertTrue($lapsed->hasValidSubscription());

        // The lapsed store's products are visible again.
        $product = $this->productIn($lapsed);
        $this->getJson("/api/v1/products/{$product->id}")->assertOk();
    }

    /** STORE-007 */
    public function test_a_price_change_applies_to_new_requests_only(): void
    {
        config()->set('marketplace.subscriptions_enabled', true);

        $plan = SubscriptionPlan::factory()->create(['price' => '150000.00']);
        $store = $this->actingAsMerchant();
        $this->post('/merchant/subscription/renew');
        $open = SubscriptionRequest::query()->sole();

        $admin = $this->actingAsAdmin();
        $this->put('/admin/subscriptions/plan', ['price' => '200000.50'])->assertSessionHas('success');

        $this->assertSame('200000.50', $plan->refresh()->price);
        $this->assertSame('150000.00', $open->refresh()->quoted_amount);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'plan.price_updated', 'actor_user_id' => $admin->id]);

        // An unpaid renewal can be declined without touching the subscription.
        $endsAt = $store->refresh()->subscription_ends_at;
        $this->post("/admin/subscriptions/{$open->id}/reject")->assertSessionHas('success');
        $this->assertSame(SubscriptionRequestStatus::Rejected, $open->refresh()->status);
        $this->assertTrue($store->refresh()->subscription_ends_at->equalTo($endsAt));

        // The next request is quoted at the new price.
        $this->actingAsMerchant($store);
        $this->post('/merchant/subscription/renew')->assertSessionHas('success');
        $this->assertSame('200000.50', SubscriptionRequest::query()->awaitingCash()->sole()->quoted_amount);
    }

    /** STORE-008 */
    public function test_a_suspended_store_is_hidden_and_frozen_and_reactivation_does_not_extend_it(): void
    {
        config()->set('marketplace.subscriptions_enabled', true);

        SubscriptionPlan::factory()->create();
        $store = $this->merchantStore();
        $product = $this->productIn($store);
        $endsAt = $store->subscription_ends_at;
        $admin = $this->actingAsAdmin();

        $this->post("/admin/stores/{$store->id}/suspend", ['reason' => 'مخالفة شروط المنصة'])->assertSessionHas('success');

        $this->assertSame(StoreStatus::Suspended, $store->refresh()->status);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'store.suspended', 'actor_user_id' => $admin->id, 'entity_id' => $store->id]);
        $this->getJson("/api/v1/stores/{$store->id}")->assertNotFound();
        $this->getJson("/api/v1/products/{$product->id}")->assertNotFound();

        // The merchant still signs in and is told why, but cannot publish or renew.
        $this->actingAsMerchant($store);
        $this->get('/merchant')->assertOk()->assertSee('المتجر معلّق من قبل الإدارة');
        $this->post('/merchant/products', $this->productForm())->assertSessionHas('error');
        $this->put('/merchant/store', $this->applicationForm())->assertSessionHas('error');
        $this->post('/merchant/subscription/renew')->assertSessionHas('error');
        $this->assertSame(1, Product::query()->count());
        $this->assertSame(0, SubscriptionRequest::query()->count());

        $this->actingAs($admin);
        $this->post("/admin/stores/{$store->id}/reactivate")->assertSessionHas('success');

        $this->assertSame(StoreStatus::Active, $store->refresh()->status);
        $this->assertTrue($store->subscription_ends_at->equalTo($endsAt->copy()->startOfSecond()));
        $this->getJson("/api/v1/stores/{$store->id}")->assertOk();
    }

    public function test_a_merchant_edits_only_their_own_store_profile(): void
    {
        $store = $this->actingAsMerchant();
        $other = $this->merchantStore();

        $this->get('/merchant/store')->assertOk()->assertSee($store->name);

        $this->put('/merchant/store', [
            ...$this->applicationForm(['name' => 'متجر الياسمين']),
            'logo' => PlaceholderImage::upload('logo.png'),
            // Not editable: ownership, status and the subscription.
            'id' => $other->id, 'owner_user_id' => $other->owner_user_id, 'status' => 'suspended', 'subscription_ends_at' => '2099-01-01',
        ])->assertSessionHas('success');

        $store->refresh();
        $this->assertSame('متجر الياسمين', $store->name);
        $this->assertSame(StoreStatus::Active, $store->status);
        $this->assertTrue($store->subscription_ends_at->isBefore(now()->addMonths(2)));
        Storage::disk('public')->assertExists($store->logo_path);
        $this->assertNotSame('متجر الياسمين', $other->refresh()->name);
    }

    public function test_when_subscriptions_are_suspended_approving_an_application_activates_the_store_directly(): void
    {
        $application = StoreApplication::factory()->create();
        $admin = $this->actingAsAdmin();

        $this->post("/admin/applications/{$application->id}/approve")->assertSessionHas('success');

        $application->refresh();
        $store = Store::query()->sole();

        $this->assertSame(ApplicationStatus::Activated, $application->status);
        $this->assertSame($admin->id, $application->reviewed_by);
        $this->assertSame($application->merchant_user_id, $store->owner_user_id);
        $this->assertSame(StoreStatus::Active, $store->status);
        $this->assertNull($store->subscription_ends_at);
        $this->assertSame(0, SubscriptionRequest::query()->count());
        $this->assertSame(0, Subscription::query()->count());
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'application.approved', 'actor_user_id' => $admin->id, 'entity_id' => $application->id]);

        // Approving a second time is refused.
        $this->post("/admin/applications/{$application->id}/approve")->assertSessionHas('error');
        $this->assertSame(1, Store::query()->count());

        // Subscription screens are suspended while free mode is active.
        $this->get('/admin/subscriptions')->assertNotFound();
        $this->get('/admin/subscriptions/expiring')->assertNotFound();

        // The merchant enters their store immediately with no expiry notices and is visible to buyers.
        $this->actingAs($store->owner()->firstOrFail());
        $this->get('/merchant')
            ->assertOk()
            ->assertSee($store->name)
            ->assertSee('مجاني')
            ->assertDontSee('انتهى اشتراك المتجر')
            ->assertDontSee('ينتهي اشتراك متجرك')
            ->assertDontSee('إدارة الاشتراك');
        $this->get('/merchant/subscription')->assertNotFound();
        $this->post('/merchant/subscription/renew')->assertNotFound();
        $this->getJson("/api/v1/stores/{$store->id}")->assertOk();
    }

    public function test_when_subscriptions_are_suspended_expired_and_expiring_stores_stay_active_without_notices(): void
    {
        $expiredStore = $this->merchantStore('expired');
        $expiringStore = $this->merchantStore();
        $expiringStore->forceFill(['subscription_ends_at' => now()->addDays(2)])->save();

        $product = $this->productIn($expiredStore);

        // Visible and sellable even with a past subscription_ends_at.
        $this->getJson("/api/v1/stores/{$expiredStore->id}")->assertOk();
        $this->getJson("/api/v1/products/{$product->id}")->assertOk();

        $this->actingAsMerchant($expiredStore);
        $this->get('/merchant')->assertOk()->assertDontSee('انتهى اشتراك المتجر')->assertDontSee('ينتهي اشتراك متجرك');
        $this->post('/merchant/products', $this->productForm())->assertSessionHas('success');

        $this->actingAsMerchant($expiringStore);
        $this->get('/merchant')->assertOk()->assertDontSee('ينتهي اشتراك متجرك');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function applicationForm(array $overrides = []): array
    {
        return [
            'name' => 'متجر الشام للأحذية',
            'description' => 'أحذية رجالية ونسائية.',
            'phone' => '0111234567',
            'governorate_id' => Governorate::factory()->create()->id,
            'city' => 'دمشق',
            'address_line' => 'شارع الحمرا، بناء 12',
            ...$overrides,
        ];
    }
}
