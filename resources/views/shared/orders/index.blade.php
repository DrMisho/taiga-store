@php($isAdmin = $portal === \App\Enums\Portal::Admin)

<x-layouts.portal title="الطلبات"
                  :subtitle="$isAdmin ? 'طلبات جميع المتاجر. كل طلب يخص متجرًا واحدًا فقط.' : 'طلبات متجرك فقط. الدفع والتسليم يتمّان خارج المنصة.'">
    <x-filters search :placeholder="$isAdmin ? 'رقم الطلب، أو اسم/هاتف/بريد المشتري...' : 'رقم الطلب، أو اسم/هاتف المشتري...'">
        <x-filter-select name="status" label="الحالة" :options="\App\Enums\OrderStatus::options()" />
        @foreach ($isAdmin ? ['store_id', 'buyer_id'] : [] as $scope)
            @if (request()->filled($scope))
                <input type="hidden" name="{{ $scope }}" value="{{ request()->integer($scope) }}">
            @endif
        @endforeach
    </x-filters>

    <x-table :rows="$orders" empty="لا توجد طلبات مطابقة." empty-icon="shopping-bag">
        <x-slot:head>
            <th>رقم الطلب</th>
            @if ($isAdmin) <th>المتجر</th> @endif
            <th>المشتري</th>
            <th>الإجمالي</th>
            <th>الحالة</th>
            <th>التاريخ</th>
            <th class="w-px"><span class="sr-only">إجراءات</span></th>
        </x-slot:head>

        @foreach ($orders as $order)
            <tr>
                <td class="ltr-text text-start font-semibold text-stone-900">{{ $order->code }}</td>
                @if ($isAdmin)
                    <td><a href="{{ route('admin.stores.show', $order->store_id) }}" class="font-medium text-brand-700 hover:underline">{{ $order->store->name }}</a></td>
                @endif
                <td>
                    <span class="block font-medium text-stone-900">{{ $order->buyer_name_snapshot }}</span>
                    <span class="ltr-text block text-start text-xs text-stone-500">{{ $order->buyer_phone_snapshot }}</span>
                </td>
                <td><x-money :amount="$order->total_amount" :currency="$order->currency" /></td>
                <td><x-badge :status="$order->status" /></td>
                <td><x-date :value="$order->created_at" /></td>
                <td><x-button :href="route($portal->route('orders.show'), $order)" variant="ghost" size="sm" icon="eye">عرض</x-button></td>
            </tr>
        @endforeach
    </x-table>
</x-layouts.portal>
