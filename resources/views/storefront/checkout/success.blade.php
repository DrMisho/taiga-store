<x-layouts.storefront title="تم تأكيد طلبك">
    <div class="mx-auto max-w-2xl space-y-6 py-4">
        <div class="rounded-2xl border border-[#E1E5EC] bg-white p-6 text-center sm:p-8">
            <div class="mx-auto grid size-14 place-items-center rounded-full bg-[#E5F4EC] text-[#15803D]">
                <x-icon name="check-circle" class="size-8" />
            </div>
            <h1 class="mt-4 text-2xl font-extrabold text-[#0F1B2D]">تم إرسال طلبك بنجاح!</h1>
            <p class="mt-1.5 text-sm text-[#5A6678]">
                تم إنشاء {{ $group->storeOrders->count() }} {{ $group->storeOrders->count() === 1 ? 'طلب' : 'طلبات مستقلة' }} بمجموع كلي
                <strong class="font-extrabold text-[#0F2744] tabular-nums">{{ \App\Support\Money::format($group->total_amount) }} ل.س</strong>.
            </p>
        </div>

        <div class="space-y-3">
            @foreach ($group->storeOrders as $order)
                <a href="{{ route('storefront.orders.show', $order->id) }}"
                   class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#E1E5EC] bg-white p-5 transition hover:border-[#C7CEDA]">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 text-xs text-[#5A6678]">
                            <span class="ltr-text font-mono font-bold text-[#0F2744]">{{ $order->displayCode() }}</span>
                            <span aria-hidden="true">·</span>
                            <span class="font-semibold text-[#B7791F]">{{ $order->status->label() }}</span>
                        </div>
                        <p class="text-sm font-bold text-[#0F1B2D]">{{ $order->store->name }}</p>
                        <p class="text-xs text-[#5A6678]">{{ $order->items->count() }} منتج</p>
                    </div>
                    <div class="text-end">
                        <p class="text-base font-extrabold text-[#0F2744] tabular-nums">{{ \App\Support\Money::format($order->total_amount) }} ل.س</p>
                        <span class="text-xs font-bold text-[#3DB582]">تفاصيل الطلب ←</span>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="flex flex-wrap justify-center gap-3">
            <a href="{{ route('storefront.orders.index') }}" class="rounded-xl bg-[#0F2744] px-6 py-3 text-sm font-bold text-white hover:bg-[#081A30]">عرض جميع طلباتي</a>
            <a href="{{ route('storefront.home') }}" class="rounded-xl border border-[#E1E5EC] bg-white px-6 py-3 text-sm font-bold text-[#0F2744] hover:bg-[#F4F6F9]">العودة للرئيسية</a>
        </div>
    </div>
</x-layouts.storefront>
