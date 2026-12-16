@php($subscriptionsEnabled = \App\Services\SubscriptionService::isEnabled())

<x-layouts.portal title="المتاجر" :subtitle="$subscriptionsEnabled ? 'المتاجر المفعَّلة على المنصة وحالة اشتراك كل منها.' : 'المتاجر المفعَّلة على المنصة.'">
    <x-filters search placeholder="اسم المتجر (يبدأ بـ)...">
        <x-filter-select name="status" label="الحالة" :options="\App\Enums\StoreStatus::options()" />
        <x-filter-select name="governorate_id" label="المحافظة" :options="$governorates" />
    </x-filters>

    <x-table :rows="$stores" empty="لا توجد متاجر مطابقة." empty-icon="briefcase">
        <x-slot:head>
            <th>المتجر</th>
            <th>التاجر</th>
            <th>المحافظة</th>
            <th>الحالة</th>
            <th>{{ $subscriptionsEnabled ? 'نهاية الاشتراك' : 'تاريخ التفعيل' }}</th>
            <th class="w-px"><span class="sr-only">إجراءات</span></th>
        </x-slot:head>

        @foreach ($stores as $store)
            <tr>
                <td>
                    <a href="{{ route('admin.stores.show', $store) }}" class="font-semibold text-stone-900 hover:text-brand-700">{{ $store->name }}</a>
                </td>
                <td>
                    <span class="block font-medium text-stone-900">{{ $store->owner->name }}</span>
                    <span class="ltr-text block text-start text-xs text-stone-500">{{ $store->owner->phone }}</span>
                </td>
                <td>{{ $store->governorate->name_ar }}</td>
                <td><x-badge :status="$store->status" /></td>
                <td>
                    @if ($subscriptionsEnabled)
                        <x-date :value="$store->subscription_ends_at" :time="false" />
                        @unless ($store->hasValidSubscription())
                            <x-badge tone="danger" class="ms-1">منتهٍ</x-badge>
                        @endunless
                    @else
                        <x-date :value="$store->activated_at" :time="false" />
                    @endif
                </td>
                <td><x-button :href="route('admin.stores.show', $store)" variant="ghost" size="sm" icon="eye">عرض</x-button></td>
            </tr>
        @endforeach
    </x-table>
</x-layouts.portal>
