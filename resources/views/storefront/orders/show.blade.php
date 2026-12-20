@php
    $statusColors = [
        'pending' => 'bg-[#FEF3DC] text-[#B7791F]',
        'confirmed' => 'bg-[#E3ECFD] text-[#2563EB]',
        'processing' => 'bg-[#EEE6FD] text-[#7C3AED]',
        'completed' => 'bg-[#DDF3E4] text-[#15803D]',
        'cancelled' => 'bg-[#FDE6DC] text-[#C2410C]',
    ];
    $canCancel = $order->status === \App\Enums\OrderStatus::Pending;
@endphp

<x-layouts.storefront :title="'الطلب '.$order->displayCode()">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <a href="{{ route('storefront.orders.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#5A6678] hover:text-[#0F2744]">
                    <x-icon name="arrow-back" class="size-3.5" /> العودة إلى طلباتي
                </a>
                <div class="mt-2 flex flex-wrap items-center gap-3">
                    <h1 class="ltr-text font-mono text-2xl font-extrabold text-[#0F1B2D]">{{ $order->displayCode() }}</h1>
                    <span class="rounded-lg px-3 py-1 text-xs font-bold {{ $statusColors[$order->status->value] ?? 'bg-[#ECEFF4] text-[#5A6678]' }}">
                        {{ $order->status->label() }}
                    </span>
                </div>
                <p class="mt-1 text-xs text-[#5A6678]">تاريخ الطلب: <x-date :value="$order->created_at" /></p>
            </div>

            <a href="{{ route('storefront.account.tickets') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-[#E1E5EC] bg-white px-4 py-2 text-xs font-bold text-[#0F2744] hover:bg-[#F4F6F9]">
                <x-icon name="message" class="size-4 text-[#3DB582]" />
                <span>فتح تذكرة دعم بخصوص الطلب</span>
            </a>
        </div>

        <div class="grid gap-6 lg:grid-cols-[1fr_22rem] lg:items-start">
            <div class="space-y-5">
                {{-- Items Card --}}
                <section class="overflow-hidden rounded-2xl border border-[#E1E5EC] bg-white">
                    <div class="border-b border-[#E1E5EC] bg-[#F4F6F9] px-5 py-3.5">
                        <h2 class="text-sm font-extrabold text-[#0F1B2D]">المنتجات المطلوبة</h2>
                    </div>
                    <div class="divide-y divide-[#E1E5EC]">
                        @foreach ($order->items as $item)
                            <div class="flex items-center justify-between gap-4 px-5 py-4 text-sm">
                                <div class="min-w-0">
                                    <p class="font-bold text-[#0F1B2D]">{{ $item->product_title_snapshot }}</p>
                                    <p class="mt-0.5 text-xs text-[#5A6678] tabular-nums">
                                        {{ \App\Support\Money::format($item->unit_price) }} ل.س × {{ $item->quantity }}
                                    </p>
                                </div>
                                <p class="shrink-0 font-extrabold text-[#0F2744] tabular-nums">
                                    {{ \App\Support\Money::format($item->line_total) }} ل.س
                                </p>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex items-baseline justify-between border-t border-[#E1E5EC] bg-[#F4F6F9] px-5 py-4 text-base font-extrabold text-[#0F2744]">
                        <span>الإجمالي</span>
                        <span class="tabular-nums">{{ \App\Support\Money::format($order->total_amount) }} ل.س</span>
                    </div>
                </section>

                {{-- Status History Timeline --}}
                <section class="rounded-2xl border border-[#E1E5EC] bg-white p-5">
                    <h2 class="text-sm font-extrabold text-[#0F1B2D]">سجل حالة الطلب</h2>
                    <ol class="mt-4 space-y-4">
                        @foreach ($order->histories as $entry)
                            <li class="flex items-start gap-3">
                                <span class="mt-1 grid size-6 shrink-0 place-items-center rounded-full bg-[#E5F4EC] text-[#0F2744]">
                                    <x-icon name="check" class="size-3.5" />
                                </span>
                                <div class="min-w-0 flex-1 text-sm">
                                    <p class="font-bold text-[#0F1B2D]">{{ $entry->to_status->label() }}</p>
                                    <p class="text-xs text-[#929CAB]"><x-date :value="$entry->created_at" /></p>
                                    @if ($entry->note)
                                        <p class="mt-1 rounded-lg bg-[#F4F6F9] px-3 py-2 text-xs text-[#5A6678]">{{ $entry->note }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>
            </div>

            <aside class="space-y-4">
                {{-- Store Details --}}
                <section class="rounded-2xl border border-[#E1E5EC] bg-white p-5 space-y-3">
                    <h2 class="text-sm font-extrabold text-[#0F1B2D]">معلومات المتجر</h2>
                    <div>
                        <p class="text-sm font-bold text-[#0F2744]">{{ $order->store->name }}</p>
                        @if ($order->store->city || $order->store->address_line)
                            <p class="mt-0.5 text-xs text-[#5A6678]">{{ trim(implode(' · ', array_filter([$order->store->city, $order->store->address_line]))) }}</p>
                        @endif
                    </div>
                    @if ($order->store->phone)
                        <div class="rounded-xl bg-[#F4F6F9] px-3.5 py-2.5 text-xs">
                            <span class="text-[#5A6678]">هاتف المتجر: </span>
                            <span class="ltr-text font-bold text-[#0F1B2D]">{{ $order->store->phone }}</span>
                        </div>
                    @endif
                </section>

                {{-- Delivery Snapshot --}}
                <section class="rounded-2xl border border-[#E1E5EC] bg-white p-5 space-y-2.5 text-xs text-[#5A6678]">
                    <h2 class="text-sm font-extrabold text-[#0F1B2D]">بيانات التوصيل</h2>
                    <p><strong class="text-[#0F1B2D]">الاسم:</strong> {{ $order->buyer_name_snapshot }}</p>
                    <p><strong class="text-[#0F1B2D]">الهاتف:</strong> <span class="ltr-text">{{ $order->buyer_phone_snapshot }}</span></p>
                    @if ($order->buyerGovernorate)
                        <p><strong class="text-[#0F1B2D]">المحافظة:</strong> {{ $order->buyerGovernorate->name_ar }}</p>
                    @endif
                    @if ($order->buyer_note)
                        <p class="rounded-lg bg-[#F4F6F9] p-3 text-[#0F1B2D]">{{ $order->buyer_note }}</p>
                    @endif
                </section>

                {{-- Cancel Pending Order --}}
                @if ($canCancel)
                    <section class="rounded-2xl border border-[#FDE6DC] bg-white p-5 space-y-3">
                        <h2 class="text-sm font-extrabold text-[#C2410C]">إلغاء الطلب</h2>
                        <p class="text-xs text-[#5A6678]">يمكنك إلغاء الطلب طالما أنه ما يزال بانتظار تأكيد المتجر.</p>
                        <form method="POST" action="{{ route('storefront.orders.cancel', $order->id) }}"
                              data-confirm="هل أنت متأكد من إلغاء هذا الطلب؟" class="space-y-3">
                            @csrf
                            <x-form.input name="note" label="سبب الإلغاء (اختياري)" maxlength="500" />
                            <button type="submit" class="h-10 w-full cursor-pointer rounded-xl border border-[#D14343]/30 bg-[#FDE6DC]/50 text-xs font-bold text-[#C2410C] transition hover:bg-[#FDE6DC]">
                                إلغاء الطلب
                            </button>
                        </form>
                    </section>
                @endif
            </aside>
        </div>
    </div>
</x-layouts.storefront>
