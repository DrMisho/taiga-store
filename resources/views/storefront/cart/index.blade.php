<x-layouts.storefront title="سلة التسوق">
    <div class="space-y-6">
        <div class="flex flex-wrap items-baseline justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-[#0F1B2D]">سلة التسوق</h1>
                <p class="mt-0.5 text-xs text-[#5A6678]">عند إتمام الشراء يُنشأ طلب مستقل لكل متجر لتسهيل المتابعة والتسليم.</p>
            </div>
            <a href="{{ route('storefront.products.index') }}" class="text-sm font-semibold text-[#3DB582] hover:text-[#0F2744]">متابعة التسوق</a>
        </div>

        @if ($items->isEmpty())
            <div class="rounded-2xl border border-[#E1E5EC] bg-white p-12 text-center">
                <x-icon name="shopping-cart" class="mx-auto size-10 text-[#929CAB]" />
                <p class="mt-3 text-base font-bold text-[#0F1B2D]">سلتك فارغة حاليًا</p>
                <p class="mt-1 text-xs text-[#5A6678]">تصفّح المنتجات وأضف ما يعجبك إلى السلة.</p>
                <a href="{{ route('storefront.products.index') }}" class="mt-5 inline-flex rounded-xl bg-[#0F2744] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#081A30]">تصفّح المنتجات</a>
            </div>
        @else
            <div class="grid gap-6 lg:grid-cols-[1fr_22rem] lg:items-start">
                <div class="space-y-4">
                    @foreach ($groups as $storeId => $storeItems)
                        @php
                            $store = $storeItems->first()->product->store;
                            $storeSubtotal = \App\Support\Money::sum(
                                $storeItems
                                    ->filter(fn ($i) => $i->product->isPurchasable())
                                    ->map(fn ($i) => \App\Support\Money::multiply($i->product->effective_price, $i->quantity)),
                            );
                        @endphp

                        <section class="overflow-hidden rounded-2xl border border-[#E1E5EC] bg-white">
                            <div class="flex items-center justify-between border-b border-[#E1E5EC] bg-[#F4F6F9] px-5 py-3">
                                <a href="{{ route('storefront.stores.show', $store->id) }}" class="flex items-center gap-2 text-sm font-bold text-[#0F2744] hover:underline">
                                    <x-icon name="store" class="size-4 text-[#3DB582]" />
                                    <span>{{ $store->name }}</span>
                                </a>
                                <span class="text-xs font-bold text-[#5A6678] tabular-nums">مجموع المتجر: {{ \App\Support\Money::format($storeSubtotal) }} ل.س</span>
                            </div>

                            <div class="divide-y divide-[#E1E5EC]">
                                @foreach ($storeItems as $item)
                                    @php
                                        $purchasable = $item->product->isPurchasable();
                                        $lineTotal = \App\Support\Money::multiply($item->product->effective_price, $item->quantity);
                                    @endphp
                                    <div class="flex flex-wrap items-center gap-4 p-4 sm:p-5">
                                        <a href="{{ route('storefront.products.show', $item->product->id) }}" class="size-20 shrink-0 overflow-hidden rounded-xl border border-[#E1E5EC] bg-[#ECEFF4]">
                                            @if ($item->product->main_image_url)
                                                <img src="{{ $item->product->main_image_url }}" alt="{{ $item->product->title }}" class="size-full object-cover">
                                            @endif
                                        </a>

                                        <div class="min-w-0 flex-1 space-y-1">
                                            <a href="{{ route('storefront.products.show', $item->product->id) }}" class="block truncate text-sm font-bold text-[#0F1B2D] hover:text-[#0F2744]">
                                                {{ $item->product->title }}
                                            </a>
                                            <p class="text-xs text-[#5A6678] tabular-nums">
                                                سعر القطعة: {{ \App\Support\Money::format($item->product->effective_price) }} ل.س
                                            </p>
                                            @if (! $purchasable)
                                                <p class="text-xs font-semibold text-[#D14343]">هذا المنتج غير متاح حاليًا، يرجى إزالته لإتمام الطلب.</p>
                                            @endif
                                        </div>

                                        <div class="flex items-center gap-3">
                                            @if ($purchasable)
                                                <form method="POST" action="{{ route('storefront.cart.update', $item->id) }}" class="flex items-center gap-1.5">
                                                    @csrf
                                                    @method('PATCH')
                                                    <label for="qty-{{ $item->id }}" class="sr-only">الكمية</label>
                                                    <input type="number" name="quantity" id="qty-{{ $item->id }}" value="{{ $item->quantity }}" min="1" max="{{ config('marketplace.limits.cart_quantity', 99) }}"
                                                           class="h-9 w-16 rounded-lg border border-[#E1E5EC] bg-[#F4F6F9] text-center text-sm font-bold text-[#0F1B2D] tabular-nums">
                                                    <button type="submit" class="h-9 cursor-pointer rounded-lg border border-[#E1E5EC] px-2.5 text-xs font-semibold text-[#0F2744] hover:bg-[#F4F6F9]">تحديث</button>
                                                </form>
                                            @endif

                                            <p class="min-w-24 text-end text-sm font-extrabold text-[#0F2744] tabular-nums">
                                                {{ \App\Support\Money::format($lineTotal) }} ل.س
                                            </p>

                                            <form method="POST" action="{{ route('storefront.cart.destroy', $item->id) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" aria-label="إزالة {{ $item->product->title }}"
                                                        class="grid size-9 cursor-pointer place-items-center rounded-lg text-[#929CAB] transition hover:bg-[#FDE6DC]/40 hover:text-[#D14343]">
                                                    <x-icon name="trash" class="size-4" />
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>

                {{-- Order Summary Sidebar --}}
                <aside class="sticky top-22 space-y-4 rounded-2xl border border-[#E1E5EC] bg-white p-5">
                    <h2 class="text-base font-extrabold text-[#0F1B2D]">ملخص السلة</h2>
                    <div class="space-y-2.5 border-y border-[#E1E5EC] py-4 text-sm">
                        <div class="flex justify-between text-[#5A6678]">
                            <span>عدد المتاجر</span>
                            <span class="font-bold text-[#0F1B2D] tabular-nums">{{ $groups->count() }}</span>
                        </div>
                        <div class="flex justify-between text-[#5A6678]">
                            <span>طريقة الدفع</span>
                            <span class="font-semibold text-[#0F1B2D]">الدفع عند الاستلام</span>
                        </div>
                        <div class="flex items-baseline justify-between pt-2 text-base font-extrabold text-[#0F2744]">
                            <span>الإجمالي</span>
                            <span class="tabular-nums">{{ \App\Support\Money::format($grandTotal) }} ل.س</span>
                        </div>
                    </div>

                    @if ($hasUnavailable)
                        <p class="text-xs font-semibold text-[#D14343]">أزِل المنتجات غير المتاحة أولًا للمتابعة إلى تأكيد الطلب.</p>
                    @else
                        <a href="{{ route('storefront.checkout.create') }}"
                           class="flex h-12 w-full items-center justify-center rounded-xl bg-[#0F2744] text-sm font-bold text-white transition hover:bg-[#081A30]">
                            إتمام الطلب
                        </a>
                    @endif
                </aside>
            </div>
        @endif
    </div>
</x-layouts.storefront>
