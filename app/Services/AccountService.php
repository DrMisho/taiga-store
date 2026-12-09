<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Exceptions\BusinessException;
use App\Models\User;
use App\Support\AccessRevoker;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Registration, credential checks, profile and password changes. Shared by
 * the buyer API and both Blade portals so the rules exist once.
 */
class AccountService
{
    public function __construct(private readonly AccessRevoker $access) {}

    /**
     * Public self-registration. The role is chosen by the endpoint, never by
     * the payload, and an administrator can never be created this way.
     *
     * @param  array{name: string, email: string, phone: string, password: string}  $data
     */
    public function register(array $data, UserRole $role): User
    {
        if ($role === UserRole::SuperAdmin) {
            throw new InvalidArgumentException('Administrators cannot be self-registered.');
        }

        return $this->create($data, $role);
    }

    /**
     * Only reachable from the console (seeder and `taiga:create-admin`);
     * no HTTP route leads here.
     *
     * @param  array{name: string, email: string, phone: string, password: string}  $data
     */
    public function createAdministrator(array $data): User
    {
        return $this->create($data, UserRole::SuperAdmin);
    }

    /**
     * @param  array{name: string, email: string, phone: string, password: string}  $data
     */
    private function create(array $data, UserRole $role): User
    {
        $user = new User([
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'phone' => $data['phone'],
            'password' => $data['password'],
        ]);
        $user->role = $role;
        $user->status = UserStatus::Active;
        $user->save();

        return $user;
    }

    /**
     * Verify credentials for an account of the given role.
     *
     * The failure message is identical for an unknown email, a wrong password
     * and an account of another role, and the check runs in constant time
     * (the guard's timebox), so it cannot be used to enumerate accounts.
     *
     * @throws ValidationException|BusinessException
     */
    public function authenticate(string $email, string $password, UserRole $role): User
    {
        $guard = Auth::guard('web');

        if (! $guard->validate(['email' => $email, 'password' => $password, 'role' => $role->value])) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        /** @var User $user */
        $user = $guard->getLastAttempted();

        if ($user->isSuspended()) {
            throw self::suspended();
        }

        return $user;
    }

    /**
     * @param  array{name: string, email: string, phone: string}  $data
     */
    public function updateProfile(User $user, array $data): void
    {
        $user->update($data);
    }

    /**
     * Change the password and sign the account out everywhere else.
     */
    public function changePassword(User $user, string $password, ?string $keepSessionId = null, int|string|null $keepTokenId = null): void
    {
        $user->password = $password;
        $user->save();

        $this->access->revoke($user, $keepSessionId, $keepTokenId);
    }

    /**
     * Always succeeds from the caller's point of view: whether the address
     * belongs to an account is never revealed.
     */
    public function sendPasswordResetLink(string $email, UserRole $role): void
    {
        Password::sendResetLink(['email' => $email, 'role' => $role->value]);
    }

    /**
     * @param  array{email: string, token: string, password: string}  $data
     */
    public function resetPassword(array $data, UserRole $role): bool
    {
        $status = Password::reset(
            [...$data, 'role' => $role->value],
            fn (User $user, string $password) => $this->changePassword($user, $password),
        );

        return $status === Password::PASSWORD_RESET;
    }

    public static function suspended(): BusinessException
    {
        return BusinessException::forbidden('تم تعليق هذا الحساب. يرجى التواصل مع إدارة المنصة.', 'ACCOUNT_SUSPENDED');
    }
}
