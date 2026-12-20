@php($buyer = auth()->user())

<x-layouts.storefront title="تأكيد الطلب">
    <div class="space-y-6">
        <div>
            <a href="{{ route('storefront.cart.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#5A6678] hover:text-[#0F2744]">
                <x-icon name="arrow-back" class="size-3.5" /> العودة إلى السلة
            </a>
            <h1 class="mt-2 text-xl font-extrabold text-[#0F1B2D]">مراجعة وتأكيد الطلب</h1>
            <p class="mt-0.5 text-xs text-[#5A6678]">سيتم إنشاء {{ $groups->count() }} {{ $groups->count() === 1 ? 'طلب مستقل' : 'طلبات مستقلة (طلب لكل متجر)' }} والدفع نقدًا عند الاستلام.</p>
        </div>

        <form method="POST" action="{{ route('storefront.checkout.store') }}" class="grid gap-6 lg:grid-cols-[1fr_24rem] lg:items-start">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

            @foreach ($items as $idx => $item)
                <input type="hidden" name="expected_prices[{{ $idx }}][product_id]" value="{{ $item->product_id }}">
                <input type="hidden" name="expected_prices[{{ $idx }}][unit_price]" value="{{ $item->product->effective_price }}">
            @endforeach

            <div class="space-y-5">
                {{-- Contact Details Snapshot --}}
                <section class="rounded-2xl border border-[#E1E5EC] bg-white p-5 space-y-4">
                    <h2 class="text-base font-extrabold text-[#0F1B2D]">بيانات التواصل والتوصيل</h2>
                    <div class="grid gap-4 rounded-xl bg-[#F4F6F9] p-4 text-sm sm:grid-cols-2">
                        <div>
                            <p class="text-xs text-[#5A6678]">الاسم</p>
                            <p class="mt-0.5 font-bold text-[#0F1B2D]">{{ $buyer->name }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-[#5A6678]">رقم الهاتف</p>
                            <p class="ltr-text mt-0.5 text-start font-bold text-[#0F1B2D]">{{ $buyer->phone }}</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <x-form.field name="governorate_id" label="المحافظة (اختياري)">
                            <select name="governorate_id" id="governorate_id" class="field-control">
                                <option value="">اختر المحافظة</option>
                                @foreach ($governorates as $gov)
                                    <option value="{{ $gov->id }}" @selected((string) old('governorate_id') === (string) $gov->id)>{{ $gov->name_ar }}</option>
                                @endforeach
                            </select>
                        </x-form.field>

                        <x-form.textarea name="buyer_note" label="ملاحظة للمتجر (العنوان التفصيلي أو وقت التوصيل المناسب)" rows="3" maxlength="1000"
                                         placeholder="مثال: حي المزة، الشارع الرئيسي، الاتصال قبل التوصيل بنصف ساعة." />
                    </div>
                </section>

                {{-- Payment Method --}}
                <section class="rounded-2xl border border-[#E1E5EC] bg-white p-5">
                    <h2 class="text-base font-extrabold text-[#0F1B2D]">طريقة الدفع</h2>
                    <div class="mt-3 flex items-start gap-3 rounded-xl border border-[#3DB582]/40 bg-[#E5F4EC]/60 p-4 text-sm">
                        <x-icon name="truck" class="mt-0.5 size-5 shrink-0 text-[#0F2744]" />
                        <div>
                            <p class="font-bold text-[#0F2744]">الدفع نقدًا عند الاستلام (COD)</p>
                            <p class="mt-0.5 text-xs text-[#5A6678]">لا يُطلب أي دفع إلكتروني. تسدّد قيمة كل طلب مباشرة عند استلامه من المتجر.</p>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Summary Sidebar --}}
            <aside class="sticky top-22 space-y-4 rounded-2xl border border-[#E1E5EC] bg-white p-5">
                <h2 class="text-base font-extrabold text-[#0F1B2D]">ملخص الطلبات</h2>

                <div class="space-y-4 divide-y divide-[#E1E5EC]">
                    @foreach ($groups as $storeItems)
                        @php
                            $store = $storeItems->first()->product->store;
                            $subtotal = \App\Support\Money::sum($storeItems->map(fn ($i) => \App\Support\Money::multiply($i->product->effective_price, $i->quantity)));
                        @endphp
                        <div class="pt-3 first:pt-0 space-y-2">
                            <p class="text-xs font-bold text-[#0F2744]">{{ $store->name }}</p>
                            @foreach ($storeItems as $item)
                                <div class="flex items-start justify-between gap-2 text-xs text-[#5A6678]">
                                    <span class="line-clamp-1">{{ $item->product->title }} × {{ $item->quantity }}</span>
                                    <span class="shrink-0 font-semibold text-[#0F1B2D] tabular-nums">{{ \App\Support\Money::format(\App\Support\Money::multiply($item->product->effective_price, $item->quantity)) }} ل.س</span>
                                </div>
                            @endforeach
                            <div class="flex justify-between text-xs font-bold text-[#0F1B2D] pt-1">
                                <span>مجموع المتجر</span>
                                <span class="tabular-nums">{{ \App\Support\Money::format($subtotal) }} ل.س</span>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex items-baseline justify-between border-t border-[#E1E5EC] pt-4 text-lg font-extrabold text-[#0F2744]">
                    <span>الإجمالي الكلي</span>
                    <span class="tabular-nums">{{ \App\Support\Money::format($grandTotal) }} ل.س</span>
                </div>

                <button type="submit" class="h-12 w-full cursor-pointer rounded-xl bg-[#3DB582] text-sm font-extrabold text-white transition hover:bg-[#339E70]">
                    تأكيد الطلب الآن
                </button>
            </aside>
        </form>
    </div>
</x-layouts.storefront>
