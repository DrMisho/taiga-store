<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\StoreStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreApplication;
use App\Models\StoreOrder;
use App\Models\SubscriptionRequest;
use App\Models\SupportTicket;
use App\Models\User;
use App\Support\Money;
use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Dashboard KPIs. Every figure is an index-backed aggregate, and each set is
 * cached briefly and refreshed in the background, so dashboards stay instant
 * however large the tables grow.
 */
class DashboardService
{
    /** Figures may be served this many times past their freshness window while a refresh runs. */
    private const STALE_FACTOR = 15;

    /**
     * @return array{stores: array<string, int>, buyers: int, active_products: int, orders: array<string, int>, expiring_soon: int, expired: int, cash_total: string, cash_this_month: string, pending_applications: int, awaiting_cash: int, open_tickets: int}
     */
    public function admin(): array
    {
        $subscriptionsEnabled = SubscriptionService::isEnabled();

        return $this->remember('dashboard.admin.'.($subscriptionsEnabled ? 'paid' : 'free'), function () use ($subscriptionsEnabled): array {
            $now = now();
            $soon = $now->copy()->addDays(config('marketplace.limits.expiring_soon_days'));

            return [
                'stores' => $this->countsByStatus(Store::query(), StoreStatus::values()),
                'buyers' => User::query()->where('role', UserRole::Buyer)->count(),
                'active_products' => Product::query()->where('status', ProductStatus::Active)->count(),
                'orders' => $this->countsByStatus(StoreOrder::query(), OrderStatus::values()),
                'expiring_soon' => $subscriptionsEnabled
                    ? Store::query()->where('status', StoreStatus::Active)
                        ->whereBetween('subscription_ends_at', [$now, $soon])->count()
                    : 0,
                'expired' => $subscriptionsEnabled
                    ? Store::query()->where('status', StoreStatus::Active)
                        ->where('subscription_ends_at', '<=', $now)->count()
                    : 0,
                // Confirmed cash receipts only; never order values (DEC-020).
                'cash_total' => $subscriptionsEnabled ? $this->confirmedCash() : '0.00',
                'cash_this_month' => $subscriptionsEnabled ? $this->confirmedCash($now->copy()->startOfMonth()) : '0.00',
                'pending_applications' => StoreApplication::query()->where('status', ApplicationStatus::PendingReview)->count(),
                'awaiting_cash' => $subscriptionsEnabled ? SubscriptionRequest::query()->awaitingCash()->count() : 0,
                'open_tickets' => SupportTicket::query()->where('status', TicketStatus::Open)->count(),
            ];
        });
    }

    /**
     * @return array{active_products: int, orders: array<string, int>, order_value: string}
     */
    public function merchant(Store $store): array
    {
        return $this->remember("dashboard.store.{$store->getKey()}", function () use ($store): array {
            $rows = $store->orders()->toBase()
                ->selectRaw('status, COUNT(*) AS orders_count, SUM(total_amount) AS orders_value')
                ->groupBy('status')
                ->get()
                ->keyBy('status');

            return [
                'active_products' => $store->products()->where('status', ProductStatus::Active)->count(),
                'orders' => collect(OrderStatus::values())
                    ->mapWithKeys(fn (string $status): array => [$status => (int) ($rows[$status]->orders_count ?? 0)])
                    ->all(),
                // Value of incoming orders, not collected money: payment happens outside the platform.
                'order_value' => Money::sum(
                    $rows->except(OrderStatus::Cancelled->value)->map(fn (object $row): string => Money::normalize((string) $row->orders_value)),
                ),
            ];
        });
    }

    public function confirmedCash(?\DateTimeInterface $since = null): string
    {
        $total = SubscriptionRequest::query()->confirmed()
            ->when($since, fn ($query) => $query->where('confirmed_at', '>=', $since))
            ->sum('confirmed_amount');

        return Money::normalize((string) ($total ?: '0'));
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<*>  $query
     * @param  list<string>  $statuses
     * @return array<string, int>
     */
    private function countsByStatus($query, array $statuses): array
    {
        $counts = $query->toBase()->selectRaw('status, COUNT(*) AS aggregate')->groupBy('status')->pluck('aggregate', 'status');

        return collect($statuses)->mapWithKeys(fn (string $status): array => [$status => (int) ($counts[$status] ?? 0)])->all();
    }

    /**
     * @template TValue
     *
     * @param  Closure(): TValue  $callback
     * @return TValue
     */
    private function remember(string $key, Closure $callback): mixed
    {
        $seconds = (int) config('marketplace.stats_cache_seconds');

        // Stale-while-revalidate: once the figures are older than `$seconds`
        // the page still gets them instantly and they are recomputed after the
        // response is sent, so no one waits for the aggregates on big tables.
        return $seconds > 0
            ? Cache::flexible($key, [$seconds, $seconds * self::STALE_FACTOR], $callback)
            : $callback();
    }
}
