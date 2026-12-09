@php($days = config('marketplace.limits.expiring_soon_days'))

<x-layouts.portal title="اشتراكات تنتهي قريبًا" :back="route('admin.subscriptions.index')"
                  :subtitle="'متاجر ينتهي اشتراكها خلال '.$days.' أيام، ومتاجر انتهى اشتراكها. المتجر المنتهي يُخفى عن المشترين تلقائيًا.'">
    @foreach ([
        ['تنتهي خلال '.$days.' أيام', $expiring, 'لا توجد اشتراكات تنتهي قريبًا.', false],
        ['اشتراكات منتهية', $expired, 'لا توجد متاجر منتهية الاشتراك.', true],
    ] as [$title, $stores, $empty, $isExpired])
        <x-table :rows="$stores" :title="$title" :empty="$empty" empty-icon="clock">
            <x-slot:head>
                <th>المتجر</th>
                <th>التاجر</th>
                <th>نهاية الاشتراك</th>
                <th>{{ $isExpired ? 'منذ' : 'المتبقي' }}</th>
                <th>طلب التجديد</th>
            </x-slot:head>

            @foreach ($stores as $store)
                <tr>
                    <td><a href="{{ route('admin.stores.show', $store) }}" class="font-semibold text-stone-900 hover:text-brand-700">{{ $store->name }}</a></td>
                    <td>
                        <span class="block font-medium text-stone-900">{{ $store->owner->name }}</span>
                        <span class="ltr-text block text-start text-xs text-stone-500">{{ $store->owner->phone }}</span>
                    </td>
                    <td><x-date :value="$store->subscription_ends_at" /></td>
                    <td>
                        @if ($isExpired)
                            <x-badge tone="danger">{{ (int) $store->subscription_ends_at->diffInDays(now()) }} يوم</x-badge>
                        @else
                            <x-badge tone="warning">{{ $store->subscriptionDaysLeft() }} يوم</x-badge>
                        @endif
                    </td>
                    <td>
                        @if ($store->subscriptionRequests->isNotEmpty())
                            <a href="{{ route('admin.subscriptions.index') }}" class="text-sm font-medium text-brand-700 hover:underline">بانتظار القبض</a>
                        @else
                            <span class="text-xs text-stone-400">لم يُطلب</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>
    @endforeach
</x-layouts.portal>
