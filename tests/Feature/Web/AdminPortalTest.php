<?php

namespace Tests\Feature\Web;

use App\Enums\StoreStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\PromotionBanner;
use App\Models\StoreApplication;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionRequest;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\SubscriptionService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_screen_of_both_portals_renders_with_real_data(): void
    {
        SubscriptionPlan::factory()->create();
        $store = $this->merchantStore();
        $product = $this->productIn($store);
        $buyer = $this->buyer();
        $order = $this->placeOrder($buyer, [$product->id => 2])->storeOrders->first();
        $banner = PromotionBanner::factory()->forProduct($product)->create();
        $application = StoreApplication::factory()->create();
        $renewal = SubscriptionRequest::factory()->for($store)->create();
        SubscriptionRequest::factory()->for($this->merchantStore('expired'))->confirmed()->create();
        $ticket = SupportTicket::factory()->for($buyer)->create();
        $merchantTicket = SupportTicket::factory()->for($store->owner()->firstOrFail())->closed()->create();

        // Route parameters for the detail screens; list screens need none.
        $parameters = [
            'admin' => ['application' => $application, 'store' => $store, 'user' => $buyer, 'order' => $order, 'ticket' => $ticket],
            'merchant' => ['product' => $product, 'order' => $order, 'ticket' => $merchantTicket],
        ];
        $users = ['admin' => $this->admin(), 'merchant' => $store->owner()->firstOrFail()];
        $visited = 0;

        foreach ($users as $portal => $user) {
            $this->actingAs($user);

            foreach ($this->screens($portal) as $route) {
                $names = $route->parameterNames();

                foreach (in_array('type', $names, true) ? ['categories', 'tags'] : [null] as $type) {
                    $url = route($route->getName(), array_filter(['type' => $type, ...array_intersect_key($parameters[$portal], array_flip($names))]));

                    $response = $this->get($url);

                    // The merchant has a store, so the application screen forwards to the dashboard.
                    if ($route->getName() === 'merchant.application.show') {
                        $response->assertRedirect(route('merchant.dashboard'));
                    } elseif (! SubscriptionService::isEnabled() && in_array('subscriptions', $route->gatherMiddleware(), true)) {
                        $response->assertNotFound();
                    } else {
                        $response->assertOk();
                    }
                    $visited++;
                }
            }
        }

        // Guards against the route filter silently matching nothing.
        $this->assertGreaterThanOrEqual(30, $visited);

        // Filters and their combinations do not break the lists.
        $this->actingAs($users['admin']);
        foreach ([
            '/admin/applications?status=pending_review', '/admin/stores?q=متجر&status=active&governorate_id='.$store->governorate_id,
            '/admin/users?role=buyer&status=active&q='.mb_substr($buyer->name, 0, 3), '/admin/users?role=merchant',
            "/admin/banners?state=active&store_id={$store->id}", '/admin/banners?state=blocked',
            '/admin/tickets?status=open&type=complaint&role=buyer', '/admin/taxonomies/categories?active=0&q=x', "/admin/users/{$store->owner_user_id}",
        ] as $url) {
            $this->get($url)->assertOk();
        }

        if (SubscriptionService::isEnabled()) {
            $this->get('/admin/subscriptions?status=confirmed&type=renewal')->assertOk();
            $this->get('/admin/subscriptions')->assertOk()->assertSee($renewal->store->name);
        } else {
            $this->get('/admin/subscriptions')->assertNotFound();
        }
        $this->get('/admin/banners')->assertOk()->assertSee($banner->store->name);
    }

    public function test_the_administration_screens_are_closed_to_everyone_else(): void
    {
        $store = $this->merchantStore();
        $buyer = $this->buyer();

        foreach ($this->screens('admin') as $route) {
            $url = route($route->getName(), collect($route->parameterNames())
                ->mapWithKeys(fn (string $name): array => [$name => $name === 'type' ? 'tags' : 1])
                ->all());

            $this->app['auth']->forgetGuards();
            $this->get($url)->assertRedirect(route('admin.login'));

            $this->actingAs($store->owner()->firstOrFail())->get($url)->assertForbidden();
            $this->actingAs($buyer)->get($url)->assertForbidden();
        }

        // State-changing administration routes too.
        $this->actingAs($store->owner()->firstOrFail());
        foreach ([
            ['post', "/admin/stores/{$store->id}/reactivate"], ['post', "/admin/users/{$buyer->id}/suspend"],
            ['put', '/admin/settings'], ['put', '/admin/subscriptions/plan'], ['post', '/admin/taxonomies/tags'],
            ['post', '/admin/applications/1/approve'], ['post', '/admin/subscriptions/1/confirm'], ['post', '/admin/orders/1/transition'],
        ] as [$method, $url]) {
            $this->{$method}($url, ['price' => '1', 'name' => 'x', 'platform_support_phone' => '0999999999'])->assertForbidden();
        }

        $this->assertSame(UserStatus::Active, $buyer->refresh()->status);
    }

    /** ADMIN-001 */
    public function test_the_dashboard_reports_confirmed_subscription_cash_never_order_values(): void
    {
        config()->set('marketplace.subscriptions_enabled', true);

        $store = $this->merchantStore();
        $this->placeOrder($this->buyer(), [$this->productIn($store, ['price' => '999999.00'])->id => 3]);

        SubscriptionRequest::factory()->for($store)->confirmed('150000.00')->create();
        SubscriptionRequest::factory()->for($this->merchantStore())->confirmed('175000.50')->create(['confirmed_at' => now()->subMonths(2)]);
        SubscriptionRequest::factory()->for($this->merchantStore())->create(['quoted_amount' => '400000.00']);
        StoreApplication::factory()->count(2)->create();
        $this->actingAsAdmin();

        $this->get('/admin')->assertOk()
            ->assertViewHas('stats', function (array $stats): bool {
                return $stats['cash_total'] === '325000.50'
                    && $stats['cash_this_month'] === '150000.00'
                    && $stats['awaiting_cash'] === 1
                    && $stats['pending_applications'] === 2
                    && $stats['stores'][StoreStatus::Active->value] === 3
                    && $stats['orders']['pending'] === 1;
            })
            ->assertSee('325,000.50')
            ->assertDontSee('2,999,997');
    }

    public function test_suspending_an_account_ends_its_access_everywhere(): void
    {
        $buyer = $this->buyer();
        $token = $buyer->createToken('phone')->plainTextToken;
        $store = $this->merchantStore();
        $merchant = $store->owner()->firstOrFail();
        $admin = $this->actingAsAdmin();

        $this->post("/admin/users/{$buyer->id}/suspend", ['reason' => 'بلاغات متكررة'])->assertSessionHas('success');

        $this->assertSame(UserStatus::Suspended, $buyer->refresh()->status);
        $this->assertSame(0, $buyer->tokens()->count());
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'user.suspended', 'actor_user_id' => $admin->id, 'entity_id' => $buyer->id]);

        // Suspending a merchant takes the store down with the account.
        $this->post("/admin/users/{$merchant->id}/suspend")->assertSessionHas('success');
        $this->assertSame(StoreStatus::Suspended, $store->refresh()->status);
        $this->getJson("/api/v1/stores/{$store->id}")->assertNotFound();

        // Administrators cannot be suspended from the panel, themselves included.
        $this->post("/admin/users/{$admin->id}/suspend")->assertSessionHas('error');
        $this->post('/admin/users/'.$this->admin()->id.'/suspend')->assertSessionHas('error');
        $this->assertSame(UserStatus::Active, $admin->refresh()->status);

        // Reactivation restores sign-in but leaves the store for a separate decision.
        $this->post("/admin/users/{$merchant->id}/reactivate")->assertSessionHas('success');
        $this->assertSame(UserStatus::Active, $merchant->refresh()->status);
        $this->assertSame(StoreStatus::Suspended, $store->refresh()->status);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['email' => $buyer->email, 'password' => 'password', 'device_name' => 'phone'])
            ->assertForbidden()->assertJsonPath('code', 'ACCOUNT_SUSPENDED');
    }

    public function test_roles_cannot_be_changed_and_administrators_cannot_be_created_from_the_panel(): void
    {
        $buyer = $this->buyer();
        $this->actingAsAdmin();

        $this->post("/admin/users/{$buyer->id}/reactivate", ['role' => 'super_admin'])->assertSessionHas('success');
        $this->assertSame(UserRole::Buyer, $buyer->refresh()->role);

        $this->post('/admin/users', ['name' => 'مدير', 'email' => 'x@example.com', 'role' => 'super_admin'])->assertStatus(405);
        $this->assertSame(1, User::query()->where('role', UserRole::SuperAdmin)->count());
    }

    public function test_the_support_phone_is_edited_by_the_administration_and_served_to_the_app(): void
    {
        $admin = $this->actingAsAdmin();

        $this->get('/admin/settings')->assertOk();
        $this->put('/admin/settings', ['platform_support_phone' => 'call-me'])->assertSessionHasErrors('platform_support_phone');
        $this->put('/admin/settings', ['platform_support_phone' => '+963944000111'])->assertSessionHas('success');

        $this->assertSame('+963944000111', app(Settings::class)->supportPhone());
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'setting.updated', 'actor_user_id' => $admin->id]);
        $this->getJson('/api/v1/settings/public')->assertOk()->assertJsonFragment(['+963944000111']);
    }

    /**
     * Every GET screen of a portal that needs a signed-in user.
     *
     * @return list<RoutingRoute>
     */
    private function screens(string $portal): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $route): bool => in_array('GET', $route->methods(), true)
                && str_starts_with((string) $route->getName(), "{$portal}.")
                && in_array('auth', $route->gatherMiddleware(), true))
            ->values()
            ->all();
    }
}
