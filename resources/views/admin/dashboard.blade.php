@use('App\Enums\OrderStatus')
@use('App\Enums\StoreStatus')
@use('App\Services\SubscriptionService')

@php($subscriptionsEnabled = SubscriptionService::isEnabled())

<x-layouts.portal title="لوحة المعلومات"
                  :subtitle="$subscriptionsEnabled ? 'نظرة عامة على المنصة. المبالغ المعروضة هي اشتراكات مؤكَّدة القبض فقط، وليست قيم الطلبات.' : 'نظرة عامة على المنصة والمتاجر والطلبات.'">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="متاجر فعّالة" :value="number_format($stats['stores'][StoreStatus::Active->value])" icon="briefcase"
                     :hint="number_format($stats['stores'][StoreStatus::Suspended->value]).' معلّقة'" :href="route('admin.stores.index')" />
        <x-stat-card label="المشترون" :value="number_format($stats['buyers'])" icon="users" tone="info"
                     :href="route('admin.users.index', ['role' => 'buyer'])" />
        <x-stat-card label="منتجات فعّالة" :value="number_format($stats['active_products'])" icon="box" tone="neutral" />
        <x-stat-card label="إجمالي الطلبات" :value="number_format(array_sum($stats['orders']))" icon="shopping-bag" tone="neutral"
                     :hint="number_format($stats['orders'][OrderStatus::Pending->value]).' بانتظار التأكيد'" :href="route('admin.orders.index')" />
    </div>

    @if ($subscriptionsEnabled)
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="اشتراكات مقبوضة هذا الشهر" icon="dollar" :href="route('admin.subscriptions.index', ['status' => 'confirmed'])">
                <x-slot:value><x-money :amount="$stats['cash_this_month']" /></x-slot:value>
            </x-stat-card>
            <x-stat-card label="إجمالي الاشتراكات المقبوضة" icon="credit-card" tone="neutral">
                <x-slot:value><x-money :amount="$stats['cash_total']" /></x-slot:value>
            </x-stat-card>
            <x-stat-card label="اشتراكات تنتهي قريبًا" :value="number_format($stats['expiring_soon'])" icon="clock" tone="warning"
                         :hint="number_format($stats['expired']).' منتهية'" :href="route('admin.subscriptions.expiring')" />
            <x-stat-card label="تذاكر دعم مفتوحة" :value="number_format($stats['open_tickets'])" icon="message" tone="info"
                         :href="route('admin.tickets.index', ['status' => 'open'])" />
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2">
            <x-stat-card label="طلبات انضمام بانتظار المراجعة" :value="number_format($stats['pending_applications'])" icon="clipboard" tone="warning"
                         :href="route('admin.applications.index', ['status' => 'pending_review'])" />
            <x-stat-card label="تذاكر دعم مفتوحة" :value="number_format($stats['open_tickets'])" icon="message" tone="info"
                         :href="route('admin.tickets.index', ['status' => 'open'])" />
        </div>
    @endif

    <div @class(['grid gap-6', 'xl:grid-cols-2' => $subscriptionsEnabled])>
        <x-table :rows="$pendingApplications" title="طلبات انضمام بانتظار المراجعة" empty="لا توجد طلبات بانتظار المراجعة." empty-icon="clipboard">
            <x-slot:actions>
                <x-button :href="route('admin.applications.index')" variant="ghost" size="sm">عرض الكل</x-button>
            </x-slot:actions>
            <x-slot:head>
                <th>المتجر</th>
                <th>التاجر</th>
                <th>تاريخ التقديم</th>
                <th class="w-px"><span class="sr-only">إجراءات</span></th>
            </x-slot:head>

            @foreach ($pendingApplications as $application)
                <tr>
                    <td class="font-medium text-stone-900">{{ $application->name }}</td>
                    <td>{{ $application->merchant->name }}</td>
                    <td><x-date :value="$application->created_at" /></td>
                    <td><x-button :href="route('admin.applications.show', $application)" variant="ghost" size="sm" icon="eye">مراجعة</x-button></td>
                </tr>
            @endforeach
        </x-table>

        @if ($subscriptionsEnabled)
            <x-table :rows="$awaitingCash" title="اشتراكات بانتظار القبض النقدي" empty="لا توجد طلبات بانتظار القبض." empty-icon="credit-card">
                <x-slot:actions>
                    <x-button :href="route('admin.subscriptions.index')" variant="ghost" size="sm">عرض الكل</x-button>
                </x-slot:actions>
                <x-slot:head>
                    <th>المتجر</th>
                    <th>النوع</th>
                    <th>المبلغ</th>
                    <th>تاريخ الطلب</th>
                </x-slot:head>

                @foreach ($awaitingCash as $request)
                    <tr>
                        <td class="font-medium text-stone-900">{{ $request->store?->name ?? $request->application?->name }}</td>
                        <td><x-badge :status="$request->type" /></td>
                        <td><x-money :amount="$request->quoted_amount" :currency="$request->currency" /></td>
                        <td><x-date :value="$request->created_at" /></td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </div>

    <x-card title="الطلبات حسب الحالة">
        <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            @foreach (OrderStatus::cases() as $status)
                <li>
                    <a href="{{ route('admin.orders.index', ['status' => $status->value]) }}" class="flex items-center justify-between gap-3 rounded-xl border border-stone-200 px-4 py-3 transition hover:border-brand-300">
                        <x-badge :status="$status" />
                        <span class="text-lg font-bold tabular-nums text-stone-900">{{ number_format($stats['orders'][$status->value]) }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </x-card>
</x-layouts.portal>
