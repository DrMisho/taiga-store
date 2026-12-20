@php
    $activeCategoryId = isset($filters['category_id']) ? (int) $filters['category_id'] : null;
    $activeParent = $selectedCategory?->parent ?? ($selectedCategory?->isParent() ? $selectedCategory : null);
@endphp

<x-layouts.storefront :title="$selectedCategory ? $selectedCategory->name : 'التسوق'">
    <div class="space-y-6">
        {{-- Header + Search & Sort Controls --}}
        <div class="rounded-2xl border border-[#E1E5EC] bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-extrabold text-[#0F1B2D]">
                        {{ $selectedCategory ? $selectedCategory->fullLabel() : 'جميع المنتجات' }}
                    </h1>
                    <p class="mt-0.5 text-xs text-[#5A6678]">تصفّح حسب القسم الرئيسي أو الفرعي، المحافظة، نوع المنتج، والترتيب.</p>
                </div>
                @if (array_filter($filters))
                    <a href="{{ route('storefront.products.index') }}" class="text-xs font-semibold text-[#D14343] hover:underline">مسح جميع الفلاتر</a>
                @endif
            </div>

            <form method="GET" action="{{ route('storefront.products.index') }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <div class="relative lg:col-span-2">
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 start-3 size-4 -translate-y-1/2 text-[#929CAB]" />
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="ابحث عن منتج..."
                           class="field-control h-10 ps-9">
                </div>

                @if ($activeCategoryId)
                    <input type="hidden" name="category_id" value="{{ $activeCategoryId }}">
                @endif

                <select name="governorate_id" class="field-control h-10 py-1.5">
                    <option value="">كل المحافظات</option>
                    @foreach ($governorates as $gov)
                        <option value="{{ $gov->id }}" @selected((int) ($filters['governorate_id'] ?? 0) === $gov->id)>{{ $gov->name_ar }}</option>
                    @endforeach
                </select>

                <select name="type" class="field-control h-10 py-1.5">
                    <option value="">كل الأنواع</option>
                    @foreach (\App\Enums\ProductType::options() as $val => $label)
                        <option value="{{ $val }}" @selected(($filters['type'] ?? '') === $val)>{{ $label }}</option>
                    @endforeach
                </select>

                <div class="flex gap-2">
                    <select name="sort" class="field-control h-10 flex-1 py-1.5">
                        <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>الأحدث</option>
                        <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>الأقل سعرًا</option>
                        <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>الأعلى سعرًا</option>
                    </select>
                    <button type="submit" class="h-10 shrink-0 cursor-pointer rounded-lg bg-[#0F2744] px-4 text-sm font-semibold text-white transition hover:bg-[#081A30] whitespace-nowrap">تطبيق</button>
                </div>
            </form>
        </div>

        <div class="grid gap-6 lg:grid-cols-[17rem_1fr]">
            {{-- Parent & Child Categories Sidebar --}}
            <aside class="self-start rounded-2xl border border-[#E1E5EC] bg-white p-4">
                <h2 class="mb-3 text-sm font-extrabold text-[#0F1B2D]">الأقسام</h2>
                <ul class="space-y-1 text-sm">
                    <li>
                        <a href="{{ route('storefront.products.index', collect($filters)->except('category_id')->all()) }}"
                           @class(['flex items-center justify-between rounded-xl px-3 py-2 font-semibold transition', 'bg-[#0F2744] text-white' => ! $activeCategoryId, 'text-[#5A6678] hover:bg-[#F4F6F9] hover:text-[#0F1B2D]' => $activeCategoryId])>
                            <span>كل الأقسام</span>
                        </a>
                    </li>
                    @foreach ($categories as $root)
                        @php
                            $isRootActive = $activeCategoryId === $root->id;
                            $isBranchOpen = $isRootActive || ($activeParent?->id === $root->id);
                        @endphp
                        <li>
                            <a href="{{ route('storefront.products.index', [...$filters, 'category_id' => $root->id]) }}"
                               @class(['flex items-center justify-between rounded-xl px-3 py-2 font-semibold transition', 'bg-[#0F2744] text-white' => $isRootActive, 'bg-[#E5F4EC] text-[#0F2744]' => ! $isRootActive && $isBranchOpen, 'text-[#0F1B2D] hover:bg-[#F4F6F9]' => ! $isBranchOpen])>
                                <span class="truncate">{{ $root->name }}</span>
                                @if ($root->activeChildren->isNotEmpty())
                                    <span class="text-xs opacity-70 tabular-nums">{{ $root->activeChildren->count() }}</span>
                                @endif
                            </a>
                            @if ($root->activeChildren->isNotEmpty() && $isBranchOpen)
                                <ul class="mt-1 space-y-0.5 border-s border-[#E1E5EC] ms-3 ps-2.5">
                                    @foreach ($root->activeChildren as $child)
                                        <li>
                                            <a href="{{ route('storefront.products.index', [...$filters, 'category_id' => $child->id]) }}"
                                               @class(['block rounded-lg px-2.5 py-1.5 text-xs font-semibold transition', 'bg-[#0F2744] text-white' => $activeCategoryId === $child->id, 'text-[#5A6678] hover:bg-[#F4F6F9] hover:text-[#0F2744]' => $activeCategoryId !== $child->id])>
                                                {{ $child->name }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </aside>

            {{-- Products Grid --}}
            <div class="space-y-5">
                @if ($products->isEmpty())
                    <div class="rounded-2xl border border-[#E1E5EC] bg-white p-12 text-center">
                        <x-icon name="box" class="mx-auto size-10 text-[#929CAB]" />
                        <p class="mt-3 text-sm font-bold text-[#0F1B2D]">لم يتم العثور على منتجات مطابقة</p>
                        <p class="mt-1 text-xs text-[#5A6678]">جرّب البحث بكلمات أخرى أو إزالة بعض الفلاتر.</p>
                        <a href="{{ route('storefront.products.index') }}" class="mt-4 inline-flex rounded-xl bg-[#0F2744] px-4 py-2 text-xs font-bold text-white">عرض جميع المنتجات</a>
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                        @foreach ($products as $product)
                            <x-storefront.product-card :product="$product" />
                        @endforeach
                    </div>

                    <div class="pt-2">
                        {{ $products->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-layouts.storefront>
