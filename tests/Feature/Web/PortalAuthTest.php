<?php

namespace Tests\Feature\Web;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PortalAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_sign_in_page_of_the_portal_they_asked_for(): void
    {
        $this->get('/')->assertOk();
        $this->get('/merchant')->assertRedirect(route('merchant.login'));
        $this->get('/merchant/products')->assertRedirect(route('merchant.login'));
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/users')->assertRedirect(route('admin.login'));
        $this->get('/cart')->assertRedirect(route('storefront.login'));

        $this->get('/merchant/login')->assertOk()->assertSee('تسجيل الدخول');
        $this->get('/admin/login')->assertOk()->assertDontSee('أنشئ حسابًا');
        $this->get('/merchant/register')->assertOk();
        $this->get('/merchant/forgot-password')->assertOk();
    }

    public function test_admin_login_ignores_stale_merchant_intended_url_and_lands_on_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        // Visiting /merchant as a guest stores /merchant as url.intended in session.
        $this->get('/merchant')->assertRedirect(route('merchant.login'));

        // Signing in at /admin/login must ignore that stale /merchant URL and go to /admin.
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    /** AUTH-001 (portal side) */
    public function test_a_merchant_registers_and_is_taken_to_the_store_application(): void
    {
        $this->post('/merchant/register', [
            'name' => 'سامر التاجر',
            'email' => 'Samer@Example.com',
            'phone' => '0933123456',
            'password' => 'secret-pass-1',
            'password_confirmation' => 'secret-pass-1',
            // Attempts to choose a role or status are ignored.
            'role' => 'super_admin',
            'status' => 'suspended',
        ])->assertRedirect(route('merchant.application.show'));

        $merchant = User::query()->where('email', 'samer@example.com')->firstOrFail();

        $this->assertSame(UserRole::Merchant, $merchant->role);
        $this->assertSame(UserStatus::Active, $merchant->status);
        $this->assertAuthenticatedAs($merchant);

        // There is no way to register an administrator.
        $this->get('/admin/register')->assertNotFound();
    }

    public function test_registration_rejects_weak_passwords_and_duplicate_emails(): void
    {
        $existing = User::factory()->create();

        $this->post('/merchant/register', [
            'name' => 'تاجر', 'email' => $existing->email, 'phone' => '0933123456',
            'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    /** AUTH-002 (portal side) */
    public function test_each_portal_only_admits_accounts_of_its_own_role(): void
    {
        $admin = User::factory()->admin()->create();
        $merchant = User::factory()->merchant()->create();
        $buyer = User::factory()->create();

        // Right password, wrong portal: the same generic failure as a wrong password.
        foreach ([['/admin/login', $merchant], ['/admin/login', $buyer], ['/merchant/login', $admin], ['/merchant/login', $buyer]] as [$url, $user]) {
            $this->post($url, ['email' => $user->email, 'password' => 'password'])
                ->assertSessionHasErrors(['email' => __('auth.failed')]);
            $this->assertGuest();
        }

        $this->post('/merchant/login', ['email' => $merchant->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => __('auth.failed')]);
        $this->assertGuest();

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        // Already signed in: the sign-in page sends them to their dashboard.
        $this->get('/admin/login')->assertRedirect(route('admin.dashboard'));
    }

    public function test_signing_in_issues_a_new_session_id(): void
    {
        $merchant = User::factory()->merchant()->create();

        $this->get('/merchant/login');
        $before = session()->getId();

        $this->post('/merchant/login', ['email' => $merchant->email, 'password' => 'password'])
            ->assertRedirect(route('merchant.dashboard'));

        $this->assertNotSame($before, session()->getId());
    }

    public function test_signed_in_users_cannot_cross_into_the_other_portal(): void
    {
        $this->actingAs(User::factory()->merchant()->create());
        $this->get('/admin')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->post('/admin/stores/1/suspend')->assertForbidden();

        $this->actingAs(User::factory()->admin()->create());
        $this->get('/merchant')->assertForbidden();

        // Buyers have no web portal at all.
        $this->actingAs(User::factory()->create());
        $this->get('/merchant')->assertForbidden();
        $this->get('/admin')->assertForbidden();
    }

    /** AUTH-003 (portal side) */
    public function test_suspended_accounts_cannot_sign_in_and_lose_an_existing_session(): void
    {
        $suspended = User::factory()->merchant()->suspended()->create();

        $this->post('/merchant/login', ['email' => $suspended->email, 'password' => 'password'])
            ->assertSessionHas('error');
        $this->assertGuest();

        // Suspended while signed in: the next request ends the session.
        $merchant = User::factory()->merchant()->create();
        $this->actingAs($merchant);
        $this->get('/merchant/application')->assertOk();

        $merchant->status = UserStatus::Suspended;
        $merchant->save();

        $this->get('/merchant/application')->assertRedirect(route('merchant.login'))->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_signing_out_ends_the_session(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/admin/logout')->assertRedirect(route('admin.login'));
        $this->assertGuest();
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_profile_can_be_updated_but_role_and_status_cannot(): void
    {
        $merchant = User::factory()->merchant()->create();
        $other = User::factory()->create();
        $this->actingAs($merchant);

        $this->get('/merchant/profile')->assertOk()->assertSee($merchant->email);

        $this->put('/merchant/profile', [
            'name' => 'اسم جديد', 'email' => 'new@example.com', 'phone' => '0999888777',
            'role' => 'super_admin', 'status' => 'suspended',
        ])->assertSessionHasNoErrors();

        $merchant->refresh();
        $this->assertSame('اسم جديد', $merchant->name);
        $this->assertSame('new@example.com', $merchant->email);
        $this->assertSame(UserRole::Merchant, $merchant->role);
        $this->assertSame(UserStatus::Active, $merchant->status);

        $this->put('/merchant/profile', ['name' => 'اسم', 'email' => $other->email, 'phone' => '0999888777'])
            ->assertSessionHasErrors('email');
    }

    public function test_changing_the_password_needs_the_current_one_and_revokes_other_devices(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->createToken('old-device');
        $this->actingAs($admin);

        $this->put('/admin/profile/password', [
            'current_password' => 'not-my-password', 'password' => 'brand-new-pass-9', 'password_confirmation' => 'brand-new-pass-9',
        ])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('password', $admin->refresh()->password));

        $this->put('/admin/profile/password', [
            'current_password' => 'password', 'password' => 'brand-new-pass-9', 'password_confirmation' => 'brand-new-pass-9',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('brand-new-pass-9', $admin->refresh()->password));
        $this->assertSame(0, $admin->tokens()->count());
        $this->assertAuthenticatedAs($admin);
    }

    public function test_password_reset_works_inside_the_users_own_portal_only(): void
    {
        Notification::fake();
        $this->withoutMiddleware(ThrottleRequests::class);

        $merchant = User::factory()->merchant()->create();
        $admin = User::factory()->admin()->create();

        // Unknown address and wrong-portal address get the same answer and no mail.
        foreach (['nobody@example.com', $admin->email] as $email) {
            $this->post('/merchant/forgot-password', ['email' => $email])->assertSessionHas('status')->assertSessionHasNoErrors();
        }
        Notification::assertNothingSent();

        $this->post('/merchant/forgot-password', ['email' => $merchant->email])->assertSessionHas('status');

        $resetUrl = null;
        Notification::assertSentTo($merchant, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($merchant, &$resetUrl): bool {
            $resetUrl = $notification->toMail($merchant)->actionUrl;

            return true;
        });

        $this->assertStringContainsString('/merchant/reset-password/', $resetUrl);
        $this->get($resetUrl)->assertOk();

        $token = basename(parse_url($resetUrl, PHP_URL_PATH));
        $form = ['email' => $merchant->email, 'password' => 'reset-pass-77', 'password_confirmation' => 'reset-pass-77'];

        // The token is useless in the other portal and with a wrong value.
        $this->post('/admin/reset-password', [...$form, 'token' => $token])->assertSessionHasErrors('email');
        $this->post('/merchant/reset-password', [...$form, 'token' => 'wrong-token'])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $merchant->refresh()->password));

        $this->post('/merchant/reset-password', [...$form, 'token' => $token])->assertRedirect(route('merchant.login'));
        $this->assertTrue(Hash::check('reset-pass-77', $merchant->refresh()->password));

        // Single use.
        $this->post('/merchant/reset-password', [...$form, 'token' => $token])->assertSessionHasErrors('email');
    }

    public function test_portal_responses_carry_the_security_headers_and_a_csp_nonce(): void
    {
        $this->withVite();

        $response = $this->post('/merchant/login', ['email' => 'nobody@example.com', 'password' => 'x']);

        $response->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $policy = $response->headers->get('Content-Security-Policy');

        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[A-Za-z0-9]{20,}'/", $policy);
        $this->assertStringContainsString("frame-ancestors 'none'", $policy);
        $this->assertStringContainsString("form-action 'self'", $policy);
        $this->assertStringNotContainsString('unsafe-inline', $policy);
        $this->assertStringNotContainsString('unsafe-eval', $policy);

        // Uploaded images may be served from another origin (CDN, bucket): only that origin is added.
        config(['filesystems.disks.public.url' => 'https://media.example.com/storage']);
        $this->assertStringContainsString(
            "img-src 'self' data: blob: https://media.example.com;",
            $this->get('/merchant/login')->headers->get('Content-Security-Policy'),
        );

        // Pages behind sign-in are never stored by shared caches.
        $this->actingAs(User::factory()->merchant()->create());
        $this->assertStringContainsString('no-store', $this->post('/merchant/application', [])->headers->get('Cache-Control'));
    }

    public function test_the_session_cookie_is_http_only_and_same_site(): void
    {
        $this->assertTrue(config('session.http_only'));
        $this->assertContains(config('session.same_site'), ['lax', 'strict']);
    }
}
