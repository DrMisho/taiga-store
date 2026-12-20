<x-layouts.storefront title="الرئيسية">
    {{-- 1. Hero Search & Promotional Banner Carousel --}}
    <section class="space-y-5">
        <div class="flex flex-col gap-4 rounded-2xl bg-[#0F2744] p-6 text-white sm:p-8 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-xl space-y-2">
                <h1 class="text-balance text-2xl font-extrabold leading-tight tracking-tight sm:text-3xl">
                    تسوّق من أفضل المتاجر السورية في مكان واحد
                </h1>
                <p class="text-sm leading-relaxed text-white/75">
                    أسعار واضحة بالليرة السورية، طلبات مستقلة لكل متجر، والدفع نقدًا عند الاستلام.
                </p>
            </div>

            <form method="GET" action="{{ route('storefront.products.index') }}" class="flex w-full max-w-md items-center gap-2">
                <label for="home-search" class="sr-only">ابحث عن منتج</label>
                <div class="relative flex-1">
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 start-3.5 size-4 -translate-y-1/2 text-[#929CAB]" />
                    <input type="search" name="q" id="home-search" placeholder="ابحث عن هاتف، لابتوب، أثاث، عطور..."
                           class="h-11 w-full rounded-xl border border-white/15 bg-white ps-10 pe-4 text-sm text-[#0F1B2D] placeholder:text-[#929CAB] focus:border-[#3DB582] focus:outline-none">
                </div>
                <button type="submit" class="h-11 shrink-0 cursor-pointer rounded-xl bg-[#3DB582] px-5 text-sm font-bold text-white transition hover:bg-[#339E70] whitespace-nowrap">
                    بحث
                </button>
            </form>
        </div>

        @if ($banners->isNotEmpty())
            <div class="relative overflow-hidden rounded-2xl border border-[#E1E5EC] bg-[#081A30]" data-banner-carousel>
                <div class="relative aspect-[16/7] max-h-96 w-full sm:aspect-[21/7]">
                    @foreach ($banners as $idx => $banner)
                        <a href="{{ route('storefront.products.show', $banner->product_id) }}"
                           data-banner-slide="{{ $idx }}"
                           @class(['absolute inset-0 block transition-opacity duration-300', 'opacity-100 z-10' => $idx === 0, 'opacity-0 pointer-events-none z-0' => $idx !== 0])>
                            <img src="{{ $banner->image_url }}" alt="{{ $banner->product->title }}"
                                 class="size-full object-cover">
                            <div class="absolute inset-0 bg-gradient-to-t from-[#081A30]/90 via-[#081A30]/35 to-transparent"></div>
                            <div class="absolute inset-x-0 bottom-0 flex flex-wrap items-end justify-between gap-4 p-5 text-white sm:p-7">
                                <div class="max-w-xl space-y-1">
                                    <p class="text-xs font-semibold text-[#3DB582]">
                                        {{ $banner->product->store?->name }}
                                        @if ($banner->product->category)
                                            · {{ $banner->product->category->name }}
                                        @endif
                                    </p>
                                    <h2 class="text-lg font-extrabold leading-snug sm:text-2xl">{{ $banner->product->title }}</h2>
                                    <p class="text-sm font-bold text-white/90 tabular-nums">{{ \App\Support\Money::format($banner->product->effective_price) }} ل.س</p>
                                </div>
                                <span class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2 text-xs font-bold text-[#0F2744] whitespace-nowrap">
                                    <span>عرض المنتج</span>
                                    <x-icon name="chevron-left" class="size-4" />
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>

                @if ($banners->count() > 1)
                    <div class="flex items-center justify-between border-t border-white/10 bg-[#0F2744] px-4 py-2.5">
                        <div class="flex items-center gap-1.5" role="tablist" aria-label="شرائح العروض">
                            @foreach ($banners as $idx => $banner)
                                <button type="button" data-banner-dot="{{ $idx }}"
                                        aria-label="العرض {{ $idx + 1 }}"
                                        @class(['h-2 cursor-pointer rounded-full transition-all', 'w-6 bg-[#3DB582]' => $idx === 0, 'w-2 bg-white/35 hover:bg-white/60' => $idx !== 0])></button>
                            @endforeach
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" data-banner-prev aria-label="العرض السابق"
                                    class="grid size-8 cursor-pointer place-items-center rounded-lg bg-white/10 text-white transition hover:bg-white/20">
                                <x-icon name="chevron-right" class="size-4" />
                            </button>
                            <button type="button" data-banner-next aria-label="العرض التالي"
                                    class="grid size-8 cursor-pointer place-items-center rounded-lg bg-white/10 text-white transition hover:bg-white/20">
                                <x-icon name="chevron-left" class="size-4" />
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </section>

    {{-- 2. Parent & Child Categories Section --}}
    @if ($categories->isNotEmpty())
        <section class="mt-10 space-y-4">
            <div class="flex items-baseline justify-between gap-4">
                <h2 class="text-xl font-extrabold text-[#0F1B2D]">الأقسام</h2>
                <a href="{{ route('storefront.products.index') }}" class="text-sm font-semibold text-[#3DB582] transition hover:text-[#0F2744]">تصفّح الكل</a>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5">
                @foreach ($categories as $category)
                    <div class="flex flex-col rounded-2xl border border-[#E1E5EC] bg-white p-4 transition hover:border-[#C7CEDA]">
                        <a href="{{ route('storefront.products.index', ['category_id' => $category->id]) }}"
                           class="flex items-center justify-between gap-2 text-sm font-bold text-[#0F2744] hover:text-[#3DB582]">
                            <span class="truncate">{{ $category->name }}</span>
                            <x-icon name="chevron-left" class="size-4 shrink-0 text-[#929CAB]" />
                        </a>
                        @if ($category->activeChildren->isNotEmpty())
                            <div class="mt-2.5 flex flex-wrap gap-x-2 gap-y-1 text-xs text-[#5A6678]">
                                @foreach ($category->activeChildren->take(4) as $child)
                                    <a href="{{ route('storefront.products.index', ['category_id' => $child->id]) }}"
                                       class="transition hover:text-[#0F2744] hover:underline">{{ $child->name }}</a>
                                    @if (! $loop->last)
                                        <span class="text-[#C7CEDA]" aria-hidden="true">·</span>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 3. Featured Stores Strip --}}
    @if ($stores->isNotEmpty())
        <section class="mt-10 space-y-4">
            <div class="flex items-baseline justify-between gap-4">
                <h2 class="text-xl font-extrabold text-[#0F1B2D]">المتاجر</h2>
                <a href="{{ route('storefront.stores.index') }}" class="text-sm font-semibold text-[#3DB582] transition hover:text-[#0F2744]">عرض جميع المتاجر</a>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($stores as $store)
                    <a href="{{ route('storefront.stores.show', $store->id) }}"
                       class="group flex items-center gap-3.5 rounded-2xl border border-[#E1E5EC] bg-white p-4 transition hover:-translate-y-0.5 hover:border-[#C7CEDA] hover:shadow-sm">
                        <div class="grid size-13 shrink-0 place-items-center overflow-hidden rounded-full bg-[#0F2744] text-base font-bold text-white">
                            @if ($store->logo_url)
                                <img src="{{ $store->logo_url }}" alt="{{ $store->name }}" loading="lazy" class="size-full object-cover">
                            @else
                                {{ mb_substr($store->name, 0, 1) }}
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="truncate text-sm font-bold text-[#0F1B2D] transition group-hover:text-[#0F2744]">{{ $store->name }}</h3>
                            <p class="mt-0.5 truncate text-xs text-[#5A6678]">
                                {{ $store->governorate?->name_ar ?? $store->city }}
                                · {{ $store->products_count }} منتج
                            </p>
                        </div>
                        <x-icon name="chevron-left" class="size-4 shrink-0 text-[#929CAB]" />
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 4. Latest Products Grid --}}
    <section class="mt-10 space-y-4">
        <div class="flex items-baseline justify-between gap-4">
            <h2 class="text-xl font-extrabold text-[#0F1B2D]">أحدث المنتجات</h2>
            <a href="{{ route('storefront.products.index') }}" class="text-sm font-semibold text-[#3DB582] transition hover:text-[#0F2744]">تصفّح كل المنتجات</a>
        </div>

        @if ($latestProducts->isEmpty())
            <div class="rounded-2xl border border-[#E1E5EC] bg-white p-12 text-center">
                <p class="text-sm font-semibold text-[#5A6678]">لا توجد منتجات متاحة حاليًا.</p>
            </div>
        @else
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($latestProducts as $product)
                    <x-storefront.product-card :product="$product" />
                @endforeach
            </div>
        @endif
    </section>

    @php($cspNonce = \Illuminate\Support\Facades\Vite::cspNonce())
    <script @if ($cspNonce) nonce="{{ $cspNonce }}" @endif>
        (() => {
            if (window.__taigaBannerCarouselBound) return;
            window.__taigaBannerCarouselBound = true;

            document.querySelectorAll('[data-banner-carousel]').forEach((carousel) => {
                const slides = Array.from(carousel.querySelectorAll('[data-banner-slide]'));
                const dots = Array.from(carousel.querySelectorAll('[data-banner-dot]'));
                if (slides.length <= 1) return;

                let current = 0;
                const goTo = (index) => {
                    current = (index + slides.length) % slides.length;
                    slides.forEach((s, i) => {
                        const active = i === current;
                        s.classList.toggle('opacity-100', active);
                        s.classList.toggle('z-10', active);
                        s.classList.toggle('opacity-0', !active);
                        s.classList.toggle('pointer-events-none', !active);
                        s.classList.toggle('z-0', !active);
                    });
                    dots.forEach((d, i) => {
                        const active = i === current;
                        d.classList.toggle('w-6', active);
                        d.classList.toggle('bg-[#3DB582]', active);
                        d.classList.toggle('w-2', !active);
                        d.classList.toggle('bg-white/35', !active);
                    });
                };

                carousel.querySelector('[data-banner-prev]')?.addEventListener('click', () => goTo(current - 1));
                carousel.querySelector('[data-banner-next]')?.addEventListener('click', () => goTo(current + 1));
                dots.forEach((dot, idx) => dot.addEventListener('click', () => goTo(idx)));

                let timer = window.setInterval(() => goTo(current + 1), 6000);
                carousel.addEventListener('mouseenter', () => window.clearInterval(timer));
                carousel.addEventListener('mouseleave', () => {
                    timer = window.setInterval(() => goTo(current + 1), 6000);
                });
            });
        })();
    </script>
</x-layouts.storefront>
