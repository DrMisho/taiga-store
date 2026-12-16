<?php

namespace App\Support;

use App\Enums\Portal;
use App\Enums\TaxonomyType;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;

/**
 * The sidebar of each portal, defined once. Badge counts come from the same
 * cached aggregates as the dashboards, so the menu costs no extra queries.
 */
class PortalNavigation
{
    public function __construct(
        private readonly Request $request,
        private readonly DashboardService $dashboard,
    ) {}

    /**
     * @return list<array{label: string|null, items: list<array{label: string, url: string, icon: string, active: bool, badge: int}>}>
     */
    public function for(Portal $portal, User $user): array
    {
        return match ($portal) {
            Portal::Admin => $this->admin(),
            Portal::Merchant => $user->store === null ? $this->applicant() : $this->merchant($user),
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function admin(): array
    {
        $stats = $this->dashboard->admin();
        $buyersOnly = $this->request->query('role') === UserRole::Buyer->value;
        $subscriptionsEnabled = SubscriptionService::isEnabled();

        $merchantItems = [
            $this->item('طلبات الانضمام', 'admin.applications.index', 'clipboard', 'admin.applications.*', $stats['pending_applications']),
            $this->item('المتاجر', 'admin.stores.index', 'briefcase', 'admin.stores.*'),
        ];

        if ($subscriptionsEnabled) {
            $merchantItems[] = $this->item('الاشتراكات والقبض', 'admin.subscriptions.index', 'credit-card', 'admin.subscriptions.index', $stats['awaiting_cash']);
            $merchantItems[] = $this->item('تنتهي قريبًا', 'admin.subscriptions.expiring', 'clock', badge: $stats['expiring_soon']);
        }

        return [
            $this->group(null, [
                $this->item('لوحة المعلومات', 'admin.dashboard', 'home'),
            ]),
            $this->group($subscriptionsEnabled ? 'التجار والاشتراكات' : 'التجار', $merchantItems),
            $this->group('السوق', [
                $this->taxonomyItem(Portal::Admin, TaxonomyType::Category, 'grid'),
                $this->taxonomyItem(Portal::Admin, TaxonomyType::Tag, 'tag'),
                $this->item('الطلبات', 'admin.orders.index', 'shopping-bag', 'admin.orders.*'),
                $this->item('البانرات', 'admin.banners.index', 'image'),
            ]),
            $this->group('المستخدمون والدعم', [
                [
                    ...$this->item('المشترون', 'admin.users.index', 'users'),
                    'url' => route('admin.users.index', ['role' => UserRole::Buyer->value]),
                    'active' => $this->request->routeIs('admin.users.index') && $buyersOnly,
                ],
                [
                    ...$this->item('كل المستخدمين', 'admin.users.index', 'user', 'admin.users.*'),
                    'active' => $this->request->routeIs('admin.users.*') && ! $buyersOnly,
                ],
                $this->item('الدعم والشكاوى', 'admin.tickets.index', 'message', 'admin.tickets.*', $stats['open_tickets']),
            ]),
            $this->group('النظام', [
                $this->item('الإعدادات', 'admin.settings.edit', 'sliders'),
                $this->item('حسابي', 'admin.profile.edit', 'shield'),
            ]),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function merchant(User $user): array
    {
        $stats = $this->dashboard->merchant($user->store);

        return [
            $this->group(null, [
                $this->item('لوحة المعلومات', 'merchant.dashboard', 'home'),
                $this->item('متجري', 'merchant.store.edit', 'briefcase'),
            ]),
            $this->group('الكتالوج', [
                $this->item('المنتجات', 'merchant.products.index', 'box', 'merchant.products.*'),
                $this->taxonomyItem(Portal::Merchant, TaxonomyType::Category, 'grid'),
                $this->taxonomyItem(Portal::Merchant, TaxonomyType::Tag, 'tag'),
                $this->item('البانرات الترويجية', 'merchant.banners.index', 'image'),
            ]),
            $this->group('المبيعات', [
                $this->item('الطلبات', 'merchant.orders.index', 'shopping-bag', 'merchant.orders.*', $stats['orders']['pending']),
            ]),
            $this->accountGroup(SubscriptionService::isEnabled() ? [$this->item('الاشتراك', 'merchant.subscription.index', 'credit-card')] : []),
        ];
    }

    /**
     * A merchant whose store is not activated yet.
     *
     * @return list<array<string, mixed>>
     */
    private function applicant(): array
    {
        return [
            $this->group(null, [
                $this->item('طلب فتح المتجر', 'merchant.application.show', 'clipboard', 'merchant.application.*'),
            ]),
            $this->accountGroup(),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $before
     * @return array<string, mixed>
     */
    private function accountGroup(array $before = []): array
    {
        return $this->group('الحساب', [
            ...$before,
            $this->item('التواصل مع الإدارة', 'merchant.tickets.index', 'message', 'merchant.tickets.*'),
            $this->item('حسابي', 'merchant.profile.edit', 'user'),
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array{label: string|null, items: list<array<string, mixed>>}
     */
    private function group(?string $label, array $items): array
    {
        return ['label' => $label, 'items' => $items];
    }

    /**
     * @return array{label: string, url: string, icon: string, active: bool, badge: int}
     */
    private function item(string $label, string $route, string $icon, ?string $activePattern = null, int $badge = 0): array
    {
        return [
            'label' => $label,
            'url' => route($route),
            'icon' => $icon,
            'active' => $this->request->routeIs($activePattern ?? $route),
            'badge' => $badge,
        ];
    }

    /**
     * @return array{label: string, url: string, icon: string, active: bool, badge: int}
     */
    private function taxonomyItem(Portal $portal, TaxonomyType $type, string $icon): array
    {
        $route = $portal->route('taxonomies.index');

        return [
            'label' => $type->plural(),
            'url' => route($route, $type),
            'icon' => $icon,
            'active' => $this->request->routeIs($portal->route('taxonomies.*')) && $this->request->route('type') === $type,
            'badge' => 0,
        ];
    }
}
