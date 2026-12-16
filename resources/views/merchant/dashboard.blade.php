@use('App\Enums\OrderStatus')

@php($orders = $stats['orders'])

<x-layouts.portal :title="'مرحبًا، '.$store->name" subtitle="ملخّص متجرك اليوم.">
    <x-slot:actions>
        <x-button :href="route('merchant.products.create')" icon="plus">منتج جديد</x-button>
    </x-slot:actions>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="طلبات بانتظار التأكيد" :value="number_format($orders[OrderStatus::Pending->value])" icon="clock" tone="warning"
                     :href="route('merchant.orders.index', ['status' => OrderStatus::Pending->value])" />
        <x-stat-card label="طلبات قيد التنفيذ" icon="refresh" tone="info"
                     :value="number_format($orders[OrderStatus::Confirmed->value] + $orders[OrderStatus::Processing->value])"
                     :href="route('merchant.orders.index')" />
        <x-stat-card label="منتجات فعّالة" :value="number_format($stats['active_products'])" icon="box" :href="route('merchant.products.index')" />
        <x-stat-card label="قيمة الطلبات الواردة" icon="dollar" tone="neutral" hint="قيمة الطلبات غير الملغاة، وليست مبالغ محصّلة.">
            <x-slot:value><x-money :amount="$stats['order_value']" /></x-slot:value>
        </x-stat-card>
    </div>

    <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
        <x-table :rows="$recentOrders" title="أحدث الطلبات" empty="لم تصلك طلبات بعد." empty-icon="shopping-bag">
            <x-slot:emptyHint>ستظهر هنا طلبات المشترين من متجرك فور وصولها.</x-slot:emptyHint>

            <x-slot:head>
                <th>رقم الطلب</th>
                <th>المشتري</th>
                <th>الإجمالي</th>
                <th>الحالة</th>
                <th>التاريخ</th>
            </x-slot:head>

            @foreach ($recentOrders as $order)
                <tr>
                    <td><a href="{{ route('merchant.orders.show', $order) }}" class="ltr-text font-semibold text-brand-700 hover:underline">{{ $order->code }}</a></td>
                    <td>{{ $order->buyer_name_snapshot }}</td>
                    <td><x-money :amount="$order->total_amount" :currency="$order->currency" /></td>
                    <td><x-badge :status="$order->status" /></td>
                    <td><x-date :value="$order->created_at" /></td>
                </tr>
            @endforeach
        </x-table>

        <div class="space-y-6">
            @if (\App\Services\SubscriptionService::isEnabled())
                <x-card title="الاشتراك">
                    <dl class="divide-y divide-stone-100">
                        <x-detail label="حالة المتجر"><x-badge :status="$store->status" /></x-detail>
                        <x-detail label="ينتهي في"><x-date :value="$store->subscription_ends_at" :time="false" /></x-detail>
                        <x-detail label="الأيام المتبقية">{{ $store->subscriptionDaysLeft() }}</x-detail>
                    </dl>
                    <x-slot:footer>
                        <a href="{{ route('merchant.subscription.index') }}" class="text-sm font-medium text-brand-700 hover:underline">إدارة الاشتراك</a>
                    </x-slot:footer>
                </x-card>
            @else
                <x-card title="حالة المتجر">
                    <dl class="divide-y divide-stone-100">
                        <x-detail label="الحالة"><x-badge :status="$store->status" /></x-detail>
                        <x-detail label="الاشتراك"><x-badge tone="success">مجاني</x-badge></x-detail>
                    </dl>
                </x-card>
            @endif

            <x-card title="الطلبات حسب الحالة">
                <ul class="space-y-3">
                    @foreach (OrderStatus::cases() as $status)
                        <li class="flex items-center justify-between text-sm">
                            <x-badge :status="$status" />
                            <span class="font-semibold tabular-nums text-stone-900">{{ number_format($orders[$status->value]) }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-card>
        </div>
    </div>
</x-layouts.portal>
