<x-layouts.storefront :title="$store->name">
    <div class="space-y-6">
        {{-- Dark Navy Store Hero (matching Taiga Store prototype) --}}
        <section class="overflow-hidden rounded-2xl bg-[#0F2744] p-6 text-white sm:p-8">
            <div class="flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
                <div class="flex items-start gap-4">
                    <div class="grid size-18 shrink-0 place-items-center overflow-hidden rounded-full border-2 border-white/20 bg-[#081A30] text-2xl font-extrabold text-white">
                        @if ($store->logo_url)
                            <img src="{{ $store->logo_url }}" alt="{{ $store->name }}" class="size-full object-cover">
                        @else
                            {{ mb_substr($store->name, 0, 1) }}
                        @endif
                    </div>
                    <div class="space-y-1.5">
                        <h1 class="text-2xl font-extrabold leading-tight">{{ $store->name }}</h1>
                        <p class="text-sm text-white/75">
                            {{ trim(implode(' · ', array_filter([$store->governorate?->name_ar, $store->city, $store->address_line]))) }}
                        </p>
                        @if ($store->description)
                            <p class="max-w-2xl pt-1 text-sm leading-relaxed text-white/85">{{ $store->description }}</p>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-6 border-t border-white/10 pt-4 text-sm md:border-t-0 md:pt-0">
                    <div>
                        <p class="text-xs text-white/60">المنتجات المتاحة</p>
                        <p class="mt-0.5 text-xl font-extrabold text-[#3DB582] tabular-nums">{{ $productsCount }}</p>
                    </div>
                    @if ($store->phone)
                        <div>
                            <p class="text-xs text-white/60">هاتف المتجر</p>
                            <p class="ltr-text mt-0.5 text-sm font-bold text-white">{{ $store->phone }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- Search & Sort inside this Store --}}
        <form method="GET" action="{{ route('storefront.stores.show', $store->id) }}"
              class="flex flex-wrap items-center gap-3 rounded-2xl border border-[#E1E5EC] bg-white p-4">
            <div class="relative min-w-52 flex-1">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 start-3 size-4 -translate-y-1/2 text-[#929CAB]" />
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="ابحث داخل {{ $store->name }}..."
                       class="field-control h-10 ps-9">
            </div>
            <select name="sort" class="field-control h-10 w-44 py-1.5">
                <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>الأحدث</option>
                <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>الأقل سعرًا</option>
                <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>الأعلى سعرًا</option>
            </select>
            <button type="submit" class="h-10 cursor-pointer rounded-lg bg-[#0F2744] px-5 text-sm font-semibold text-white transition hover:bg-[#081A30]">بحث</button>
            @if (array_filter($filters))
                <a href="{{ route('storefront.stores.show', $store->id) }}" class="text-xs font-semibold text-[#D14343] hover:underline">إعادة ضبط</a>
            @endif
        </form>

        {{-- Store Products --}}
        @if ($products->isEmpty())
            <div class="rounded-2xl border border-[#E1E5EC] bg-white p-12 text-center">
                <x-icon name="box" class="mx-auto size-10 text-[#929CAB]" />
                <p class="mt-3 text-sm font-bold text-[#0F1B2D]">لا توجد منتجات مطابقة في هذا المتجر</p>
            </div>
        @else
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($products as $product)
                    <x-storefront.product-card :product="$product" />
                @endforeach
            </div>

            <div class="pt-2">{{ $products->links() }}</div>
        @endif
    </div>
</x-layouts.storefront>
