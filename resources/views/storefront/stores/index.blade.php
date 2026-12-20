<x-layouts.storefront title="المتاجر">
    <div class="space-y-6">
        <div class="rounded-2xl border border-[#E1E5EC] bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-extrabold text-[#0F1B2D]">المتاجر</h1>
                    <p class="mt-0.5 text-xs text-[#5A6678]">تصفّح المتاجر المعتمدة حسب المحافظة أو ابحث باسم المتجر.</p>
                </div>
                @if (array_filter($filters))
                    <a href="{{ route('storefront.stores.index') }}" class="text-xs font-semibold text-[#D14343] hover:underline">مسح الفلاتر</a>
                @endif
            </div>

            <form method="GET" action="{{ route('storefront.stores.index') }}" class="mt-4 grid gap-3 sm:grid-cols-3">
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 start-3 size-4 -translate-y-1/2 text-[#929CAB]" />
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="ابحث باسم المتجر..."
                           class="field-control h-10 ps-9">
                </div>

                <select name="governorate_id" class="field-control h-10 py-1.5">
                    <option value="">كل المحافظات</option>
                    @foreach ($governorates as $gov)
                        <option value="{{ $gov->id }}" @selected((int) ($filters['governorate_id'] ?? 0) === $gov->id)>{{ $gov->name_ar }}</option>
                    @endforeach
                </select>

                <button type="submit" class="h-10 cursor-pointer rounded-lg bg-[#0F2744] px-5 text-sm font-semibold text-white transition hover:bg-[#081A30]">بحث</button>
            </form>
        </div>

        @if ($stores->isEmpty())
            <div class="rounded-2xl border border-[#E1E5EC] bg-white p-12 text-center">
                <x-icon name="store" class="mx-auto size-10 text-[#929CAB]" />
                <p class="mt-3 text-sm font-bold text-[#0F1B2D]">لا توجد متاجر مطابقة</p>
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($stores as $store)
                    <a href="{{ route('storefront.stores.show', $store->id) }}"
                       class="group flex flex-col rounded-2xl border border-[#E1E5EC] bg-white p-5 transition hover:-translate-y-0.5 hover:border-[#C7CEDA] hover:shadow-md">
                        <div class="flex items-center gap-3.5">
                            <div class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-full bg-[#0F2744] text-lg font-bold text-white">
                                @if ($store->logo_url)
                                    <img src="{{ $store->logo_url }}" alt="{{ $store->name }}" loading="lazy" class="size-full object-cover">
                                @else
                                    {{ mb_substr($store->name, 0, 1) }}
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <h2 class="truncate text-base font-extrabold text-[#0F1B2D] group-hover:text-[#0F2744]">{{ $store->name }}</h2>
                                <p class="mt-0.5 truncate text-xs text-[#5A6678]">
                                    {{ trim(implode(' · ', array_filter([$store->governorate?->name_ar, $store->city]))) }}
                                </p>
                            </div>
                        </div>
                        @if ($store->description)
                            <p class="mt-3 line-clamp-2 text-xs leading-relaxed text-[#5A6678]">{{ $store->description }}</p>
                        @endif
                        <div class="mt-auto flex items-center justify-between border-t border-[#E1E5EC] pt-3.5 text-xs">
                            <span class="font-semibold text-[#0F2744] tabular-nums">{{ $store->products_count }} منتج متاح</span>
                            <span class="font-bold text-[#3DB582]">زيارة المتجر ←</span>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="pt-2">{{ $stores->links() }}</div>
        @endif
    </div>
</x-layouts.storefront>
