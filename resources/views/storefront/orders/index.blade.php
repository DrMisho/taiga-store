@php
    $statusColors = [
        'pending' => 'bg-[#FEF3DC] text-[#B7791F]',
        'confirmed' => 'bg-[#E3ECFD] text-[#2563EB]',
        'processing' => 'bg-[#EEE6FD] text-[#7C3AED]',
        'completed' => 'bg-[#DDF3E4] text-[#15803D]',
        'cancelled' => 'bg-[#FDE6DC] text-[#C2410C]',
    ];
@endphp

<x-layouts.storefront title="طلباتي">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold text-[#0F1B2D]">طلباتي</h1>
                <p class="mt-0.5 text-xs text-[#5A6678]">تابع حالة طلباتك لدى كل متجر بشكل مستقل.</p>
            </div>

            <div class="flex flex-wrap items-center gap-1 rounded-xl bg-[#ECEFF4] p-1 text-xs font-semibold">
                <a href="{{ route('storefront.orders.index') }}"
                   @class(['rounded-lg px-3 py-1.5 transition whitespace-nowrap', 'bg-white text-[#0F2744] shadow-xs' => ! $activeStatus, 'text-[#5A6678] hover:text-[#0F1B2D]' => $activeStatus])>
                    الكل
                </a>
                @foreach (\App\Enums\OrderStatus::cases() as $status)
                    <a href="{{ route('storefront.orders.index', ['status' => $status->value]) }}"
                       @class(['rounded-lg px-3 py-1.5 transition whitespace-nowrap', 'bg-white text-[#0F2744] shadow-xs' => $activeStatus === $status->value, 'text-[#5A6678] hover:text-[#0F1B2D]' => $activeStatus !== $status->value])>
                        {{ $status->label() }}
                    </a>
                @endforeach
            </div>
        </div>

        @if ($orders->isEmpty())
            <div class="rounded-2xl border border-[#E1E5EC] bg-white p-12 text-center">
                <x-icon name="shopping-bag" class="mx-auto size-10 text-[#929CAB]" />
                <p class="mt-3 text-base font-bold text-[#0F1B2D]">لا توجد طلبات حتى الآن</p>
                <a href="{{ route('storefront.products.index') }}" class="mt-4 inline-flex rounded-xl bg-[#0F2744] px-5 py-2.5 text-sm font-bold text-white">ابدأ التسوّق</a>
            </div>
        @else
            <div class="space-y-3">
                @foreach ($orders as $order)
                    <a href="{{ route('storefront.orders.show', $order->id) }}"
                       class="block rounded-2xl border border-[#E1E5EC] bg-white p-5 transition hover:border-[#C7CEDA] hover:shadow-xs">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="ltr-text font-mono font-bold text-[#0F2744]">{{ $order->displayCode() }}</span>
                                    <span class="rounded-md px-2 py-0.5 text-[11px] font-bold {{ $statusColors[$order->status->value] ?? 'bg-[#ECEFF4] text-[#5A6678]' }}">
                                        {{ $order->status->label() }}
                                    </span>
                                    <span class="text-[#929CAB]">· <x-date :value="$order->created_at" /></span>
                                </div>
                                <p class="text-sm font-extrabold text-[#0F1B2D]">{{ $order->store->name }}</p>
                                <p class="text-xs text-[#5A6678]">
                                    {{ $order->items->count() }} منتج ·
                                    {{ $order->items->pluck('product_title_snapshot')->take(2)->implode('، ') }}@if ($order->items->count() > 2) ... @endif
                                </p>
                            </div>
                            <div class="text-end">
                                <p class="text-base font-extrabold text-[#0F2744] tabular-nums">{{ \App\Support\Money::format($order->total_amount) }} ل.س</p>
                                <span class="text-xs font-bold text-[#3DB582]">عرض التفاصيل ←</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="pt-2">{{ $orders->links() }}</div>
        @endif
    </div>
</x-layouts.storefront>
