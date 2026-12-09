<?php

namespace Tests\Feature\Api;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Services\UserModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    private const REGISTRATION = [
        'name' => 'مشتري جديد',
        'email' => 'Buyer@Example.com',
        'phone' => '0999123456',
        'password' => 'secret-pass-1',
        'password_confirmation' => 'secret-pass-1',
    ];

    public function test_buyer_registers_and_receives_a_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', self::REGISTRATION)
            ->assertCreated()
            ->assertJsonPath('data.user.email', 'buyer@example.com')
            ->assertJsonMissingPath('data.user.password');

        $buyer = User::query()->where('email', 'buyer@example.com')->sole();
        $this->assertSame(UserRole::Buyer, $buyer->role);
        $this->assertTrue(Hash::check('secret-pass-1', $buyer->password));

        $this->withToken($response->json('data.token'))->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.phone', '0999123456');
    }

    /** AUTH-001 */
    public function test_role_in_the_registration_payload_is_ignored_and_no_admin_is_created(): void
    {
        $this->postJson('/api/v1/auth/register', [...self::REGISTRATION, 'role' => 'super_admin', 'status' => 'active'])
            ->assertCreated();

        $this->assertSame(UserRole::Buyer, User::query()->sole()->role);
        $this->assertSame(0, User::query()->where('role', UserRole::SuperAdmin)->count());
    }

    public function test_registration_validates_input_and_rejects_a_duplicate_email(): void
    {
        User::factory()->create(['email' => 'buyer@example.com']);

        $this->postJson('/api/v1/auth/register', [...self::REGISTRATION, 'phone' => 'abc', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_FAILED')
            ->assertJsonValidationErrors(['email', 'phone', 'password']);
    }

    public function test_login_returns_a_token_and_logout_revokes_only_that_token(): void
    {
        $buyer = User::factory()->create(['email' => 'b@example.com']);
        $credentials = ['email' => 'b@example.com', 'password' => 'password'];

        $phone = $this->postJson('/api/v1/auth/login', [...$credentials, 'device_name' => 'phone'])->assertOk()->json('data.token');
        $tablet = $this->postJson('/api/v1/auth/login', [...$credentials, 'device_name' => 'tablet'])->assertOk()->json('data.token');

        $this->withToken($phone)->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->assertSame(['tablet'], $buyer->tokens()->pluck('name')->all());

        Auth::forgetGuards();
        $this->withToken($phone)->getJson('/api/v1/me')->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
        $this->withToken($tablet)->getJson('/api/v1/me')->assertOk();
    }

    public function test_login_fails_identically_for_wrong_password_unknown_email_and_non_buyer_accounts(): void
    {
        User::factory()->create(['email' => 'b@example.com']);
        User::factory()->merchant()->create(['email' => 'm@example.com']);
        User::factory()->admin()->create(['email' => 'a@example.com']);

        $messages = [];

        foreach ([['b@example.com', 'wrong'], ['nobody@example.com', 'password'], ['m@example.com', 'password'], ['a@example.com', 'password']] as [$email, $password]) {
            $messages[] = $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => $password, 'device_name' => 'x'])
                ->assertStatus(422)
                ->assertJsonPath('code', 'VALIDATION_FAILED')
                ->json('errors.email.0');
        }

        $this->assertCount(1, array_unique($messages));
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_is_rate_limited(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/v1/auth/login', ['email' => 'x@example.com', 'password' => 'nope', 'device_name' => 'x'])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'x@example.com', 'password' => 'nope', 'device_name' => 'x'])
            ->assertStatus(429)
            ->assertJsonPath('code', 'RATE_LIMITED');
    }

    public function test_suspended_buyer_cannot_login_and_loses_existing_tokens(): void
    {
        $buyer = User::factory()->create(['email' => 'b@example.com']);
        $token = $buyer->createToken('phone')->plainTextToken;

        app(UserModerationService::class)->suspend($buyer, $this->admin());

        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['email' => 'b@example.com', 'password' => 'password', 'device_name' => 'x'])
            ->assertForbidden()
            ->assertJsonPath('code', 'ACCOUNT_SUSPENDED');
    }

    public function test_buyer_updates_profile_and_cannot_take_another_users_email(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $this->actingAsBuyer();

        $this->patchJson('/api/v1/me', ['name' => 'اسم جديد'])->assertOk()->assertJsonPath('data.name', 'اسم جديد');
        $this->patchJson('/api/v1/me', ['email' => 'taken@example.com'])->assertStatus(422)->assertJsonValidationErrors('email');
        // Mass assignment guard: role and status are never accepted.
        $this->patchJson('/api/v1/me', ['name' => 'x y', 'role' => 'super_admin'])->assertOk();

        $this->assertSame(0, User::query()->where('role', UserRole::SuperAdmin)->count());
    }

    public function test_changing_password_requires_the_current_one_and_signs_out_other_devices(): void
    {
        $buyer = User::factory()->create();
        $current = $buyer->createToken('phone')->plainTextToken;
        $buyer->createToken('old-tablet');

        $this->withToken($current)->patchJson('/api/v1/me/password', [
            'current_password' => 'wrong', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1',
        ])->assertStatus(422)->assertJsonValidationErrors('current_password');

        $this->withToken($current)->patchJson('/api/v1/me/password', [
            'current_password' => 'password', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1',
        ])->assertOk();

        $this->assertTrue(Hash::check('new-secret-1', $buyer->refresh()->password));
        $this->assertSame(['phone'], $buyer->tokens()->pluck('name')->all());
    }

    public function test_forgot_password_answers_the_same_for_known_and_unknown_addresses(): void
    {
        Notification::fake();
        $buyer = User::factory()->create(['email' => 'b@example.com']);

        $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'b@example.com'])->assertOk()->json();
        $unknown = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nobody@example.com'])->assertOk()->json();

        $this->assertSame($known, $unknown);
        Notification::assertSentToTimes($buyer, ResetPasswordNotification::class, 1);
    }

    public function test_password_reset_with_a_valid_token_changes_the_password_and_revokes_tokens(): void
    {
        $buyer = User::factory()->create(['email' => 'b@example.com']);
        $buyer->createToken('phone');
        $token = Password::createToken($buyer);

        $payload = ['email' => 'b@example.com', 'password' => 'fresh-secret-9', 'password_confirmation' => 'fresh-secret-9'];

        $this->postJson('/api/v1/auth/reset-password', [...$payload, 'token' => 'invalid'])->assertStatus(422);
        $this->postJson('/api/v1/auth/reset-password', [...$payload, 'token' => $token])->assertOk();

        $this->assertTrue(Hash::check('fresh-secret-9', $buyer->refresh()->password));
        $this->assertSame(0, $buyer->tokens()->count());
    }

    /** AUTH-003 */
    public function test_buyer_endpoints_reject_guests_and_tokens_of_other_roles(): void
    {
        $this->getJson('/api/v1/cart')->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');

        // A token that somehow belongs to a merchant is still refused.
        $merchant = User::factory()->merchant()->create();
        $this->withToken($merchant->createToken('x')->plainTextToken)
            ->getJson('/api/v1/cart')
            ->assertForbidden()
            ->assertJsonPath('code', 'FORBIDDEN');
    }
}
