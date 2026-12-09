<?php

namespace App\Enums;

use Illuminate\Http\Request;

/**
 * The two Blade portals. Both share the auth controllers, the layout and the
 * profile screen; this enum carries the differences.
 */
enum Portal: string
{
    case Admin = 'admin';
    case Merchant = 'merchant';

    public static function fromRequest(Request $request): self
    {
        return $request->is('admin', 'admin/*') ? self::Admin : self::Merchant;
    }

    public static function forRole(UserRole $role): ?self
    {
        return match ($role) {
            UserRole::SuperAdmin => self::Admin,
            UserRole::Merchant => self::Merchant,
            UserRole::Buyer => null,
        };
    }

    public function role(): UserRole
    {
        return match ($this) {
            self::Admin => UserRole::SuperAdmin,
            self::Merchant => UserRole::Merchant,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'لوحة الإدارة',
            self::Merchant => 'لوحة التاجر',
        };
    }

    public function route(string $name): string
    {
        return $this->value.'.'.$name;
    }
}
