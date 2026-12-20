@php
    $isFavorite = (bool) ($product->getAttribute('is_favorite') ?? false);
    $buyer = auth()->user();
    $isBuyer = $buyer?->isBuyer() ?? false;
    $galleryUrls = collect([$product->main_image_url, ...$product->images->pluck('url')->all()])->filter()->values();
@endphp

<x-layouts.storefront :title="$product->title">
    <div class="space-y-8">
        {{-- Breadcrumb --}}
        <nav class="flex flex-wrap items-center gap-2 text-xs text-[#5A6678]" aria-label="مسار التنقل">
            <a href="{{ route('storefront.home') }}" class="hover:text-[#0F2744]">الرئيسية</a>
            <span aria-hidden="true">/</span>
            @if ($product->category?->parent)
                <a href="{{ route('storefront.products.index', ['category_id' => $product->category->parent->id]) }}" class="hover:text-[#0F2744]">{{ $product->category->parent->name }}</a>
                <span aria-hidden="true">/</span>
            @endif
            @if ($product->category)
                <a href="{{ route('storefront.products.index', ['category_id' => $product->category->id]) }}" class="hover:text-[#0F2744]">{{ $product->category->name }}</a>
                <span aria-hidden="true">/</span>
            @endif
            <span class="font-semibold text-[#0F1B2D]">{{ $product->title }}</span>
        </nav>

        {{-- Contiguous PDP Split: Gallery + Purchase Module --}}
        <div class="grid gap-6 lg:grid-cols-[1.1fr_1fr] lg:items-start">
            {{-- Gallery --}}
            <div class="space-y-3" data-product-gallery>
                <div class="aspect-square overflow-hidden rounded-2xl border border-[#E1E5EC] bg-white">
                    @if ($galleryUrls->isNotEmpty())
                        <img src="{{ $galleryUrls->first() }}" alt="{{ $product->title }}" data-gallery-main
                             class="size-full object-cover">
                    @else
                        <div class="flex size-full items-center justify-center bg-[#ECEFF4] text-[#929CAB]">
                            <x-icon name="box" class="size-12 opacity-50" />
                        </div>
                    @endif
                </div>

                @if ($galleryUrls->count() > 1)
                    <div class="flex flex-wrap gap-2.5">
                        @foreach ($galleryUrls as $idx => $url)
                            <button type="button" data-gallery-thumb="{{ $url }}"
                                    aria-label="صورة {{ $idx + 1 }}"
                                    @class(['size-18 cursor-pointer overflow-hidden rounded-xl border-2 bg-white transition', 'border-[#0F2744]' => $idx === 0, 'border-[#E1E5EC] hover:border-[#C7CEDA]' => $idx !== 0])>
                                <img src="{{ $url }}" alt="{{ $product->title }}" class="size-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Purchase Module & Store Card --}}
            <div class="space-y-4">
                <div class="space-y-4 rounded-2xl border border-[#E1E5EC] bg-white p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2 text-xs text-[#5A6678]">
                            @if ($product->category)
                                <a href="{{ route('storefront.products.index', ['category_id' => $product->category->id]) }}" class="font-semibold text-[#0F2744] hover:underline">
                                    {{ $product->category->fullLabel() }}
                                </a>
                                <span aria-hidden="true">·</span>
                            @endif
                            <span>{{ $product->type->label() }}</span>
                            @if ($product->sku)
                                <span aria-hidden="true">·</span>
                                <span class="ltr-text font-mono text-[11px] text-[#929CAB]">{{ $product->sku }}</span>
                            @endif
                        </div>

                        @if ($isBuyer)
                            <form method="POST" action="{{ route('storefront.favorites.toggle', $product->id) }}">
                                @csrf
                                <button type="submit"
                                        aria-label="{{ $isFavorite ? 'إزالة من المفضلة' : 'إضافة إلى المفضلة' }}"
                                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-[#E1E5EC] px-3 py-1.5 text-xs font-semibold transition {{ $isFavorite ? 'border-[#D14343]/30 bg-[#FDE6DC]/40 text-[#D14343]' : 'text-[#5A6678] hover:border-[#C7CEDA] hover:text-[#D14343]' }}">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="{{ $isFavorite ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                                    </svg>
                                    <span>{{ $isFavorite ? 'في المفضلة' : 'حفظ' }}</span>
                                </button>
                            </form>
                        @endif
                    </div>

                    <h1 class="text-2xl font-extrabold leading-snug text-[#0F1B2D]">{{ $product->title }}</h1>
                    <p class="text-sm leading-relaxed text-[#5A6678]">{{ $product->short_description }}</p>

                    <div class="border-y border-[#E1E5EC] py-4">
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-extrabold text-[#0F2744] tabular-nums">{{ \App\Support\Money::format($product->effective_price) }}</span>
                            <span class="text-base font-bold text-[#5A6678]">ل.س</span>
                        </div>
                    </div>

                    @if ($product->tags->isNotEmpty())
                        <div class="text-xs text-[#5A6678]">
                            <span class="font-semibold text-[#0F1B2D]">الوسوم: </span>
                            {{ $product->tags->pluck('name')->implode(' · ') }}
                        </div>
                    @endif

                    {{-- Add to Cart CTA --}}
                    @if ($isBuyer)
                        <form method="POST" action="{{ route('storefront.cart.store') }}" class="flex flex-wrap items-center gap-3 pt-1">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            <div class="flex items-center rounded-xl border border-[#E1E5EC] bg-[#F4F6F9]">
                                <label for="product-qty" class="sr-only">الكمية</label>
                                <input type="number" name="quantity" id="product-qty" value="1" min="1" max="{{ config('marketplace.limits.cart_quantity', 99) }}"
                                       class="h-12 w-20 bg-transparent text-center text-sm font-bold text-[#0F1B2D] tabular-nums focus:outline-none">
                            </div>
                            <button type="submit" class="flex h-12 flex-1 cursor-pointer items-center justify-center gap-2 rounded-xl bg-[#0F2744] px-6 text-sm font-bold text-white transition hover:bg-[#081A30] whitespace-nowrap">
                                <x-icon name="shopping-cart" class="size-4.5" />
                                <span>أضف إلى السلة</span>
                            </button>
                        </form>
                    @elseif (! $buyer)
                        <a href="{{ route('storefront.login') }}"
                           class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#0F2744] px-6 text-sm font-bold text-white transition hover:bg-[#081A30]">
                            <x-icon name="shopping-cart" class="size-4.5" />
                            <span>سجّل دخولك كمشتري لإضافة المنتج للسلة</span>
                        </a>
                    @endif

                    {{-- Cash on Delivery Note --}}
                    <div class="flex items-start gap-3 rounded-xl border border-[#E1E5EC] bg-[#F4F6F9] p-3.5 text-xs leading-relaxed text-[#5A6678]">
                        <x-icon name="truck" class="mt-0.5 size-4.5 shrink-0 text-[#3DB582]" />
                        <div>
                            <p class="font-bold text-[#0F2744]">الدفع نقدًا عند الاستلام</p>
                            <p class="mt-0.5">لا يوجد دفع إلكتروني داخل المنصة. سيتواصل معك المتجر لتأكيد الطلب وترتيب التوصيل.</p>
                        </div>
                    </div>
                </div>

                {{-- Store Card --}}
                <a href="{{ route('storefront.stores.show', $product->store->id) }}"
                   class="flex items-center gap-3.5 rounded-2xl border border-[#E1E5EC] bg-white p-4 transition hover:border-[#C7CEDA]">
                    <div class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-full bg-[#0F2744] text-sm font-bold text-white">
                        @if ($product->store->logo_url)
                            <img src="{{ $product->store->logo_url }}" alt="{{ $product->store->name }}" class="size-full object-cover">
                        @else
                            {{ mb_substr($product->store->name, 0, 1) }}
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold text-[#0F1B2D]">{{ $product->store->name }}</p>
                        <p class="mt-0.5 truncate text-xs text-[#5A6678]">
                            {{ trim(implode(' · ', array_filter([$product->store->governorate?->name_ar, $product->store->city]))) }}
                        </p>
                    </div>
                    <span class="shrink-0 text-xs font-bold text-[#3DB582]">زيارة المتجر</span>
                </a>
            </div>
        </div>

        {{-- Full Description & Specifications --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-2xl border border-[#E1E5EC] bg-white p-6">
                <h2 class="text-base font-extrabold text-[#0F1B2D]">الوصف التفصيلي</h2>
                <div class="mt-3 whitespace-pre-line text-sm leading-7 text-[#5A6678]">{{ $product->description }}</div>
            </section>

            <section class="rounded-2xl border border-[#E1E5EC] bg-white p-6">
                <h2 class="text-base font-extrabold text-[#0F1B2D]">المواصفات</h2>
                @if (! empty($product->specifications))
                    <dl class="mt-3 divide-y divide-[#E1E5EC] overflow-hidden rounded-xl border border-[#E1E5EC]">
                        @foreach ($product->specifications as $idx => $spec)
                            <div @class(['flex items-center justify-between gap-4 px-4 py-3 text-sm', 'bg-[#F4F6F9]' => $idx % 2 === 0, 'bg-white' => $idx % 2 !== 0])>
                                <dt class="font-medium text-[#5A6678]">{{ $spec['name'] ?? '' }}</dt>
                                <dd class="font-bold text-[#0F1B2D]">{{ $spec['value'] ?? '' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @else
                    <p class="mt-3 text-sm text-[#929CAB]">لا توجد مواصفات إضافية مسجلة لهذا المنتج.</p>
                @endif
            </section>
        </div>

        {{-- Related Products from the Same Store --}}
        @if ($relatedProducts->isNotEmpty())
            <section class="space-y-4">
                <div class="flex items-baseline justify-between">
                    <h2 class="text-lg font-extrabold text-[#0F1B2D]">منتجات أخرى من {{ $product->store->name }}</h2>
                    <a href="{{ route('storefront.stores.show', $product->store->id) }}" class="text-sm font-semibold text-[#3DB582] hover:text-[#0F2744]">عرض المتجر</a>
                </div>
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    @foreach ($relatedProducts as $item)
                        <x-storefront.product-card :product="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    @php($cspNonce = \Illuminate\Support\Facades\Vite::cspNonce())
    <script @if ($cspNonce) nonce="{{ $cspNonce }}" @endif>
        (() => {
            if (window.__taigaGalleryBound) return;
            window.__taigaGalleryBound = true;

            document.addEventListener('click', (event) => {
                const thumb = event.target.closest?.('[data-gallery-thumb]');
                if (!thumb) return;
                const gallery = thumb.closest('[data-product-gallery]');
                const main = gallery?.querySelector('[data-gallery-main]');
                if (!main) return;
                main.src = thumb.dataset.galleryThumb;
                gallery.querySelectorAll('[data-gallery-thumb]').forEach((btn) => {
                    btn.classList.remove('border-[#0F2744]');
                    btn.classList.add('border-[#E1E5EC]');
                });
                thumb.classList.remove('border-[#E1E5EC]');
                thumb.classList.add('border-[#0F2744]');
            });
        })();
    </script>
</x-layouts.storefront>
