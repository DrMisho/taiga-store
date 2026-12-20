@php
    $editing = $product->exists;
    $limits = config('marketplace.limits');

    // After a failed submit show what was typed; otherwise what is stored.
    $specifications = old('specifications', $product->specifications ?? []);
    $tags = old('tags', $editing ? $product->tags->pluck('name')->implode('، ') : '');
    $selectedCategoryId = (string) old('category_id', $product->category_id);

    $isUsd = old('currency') !== null
        ? old('currency') === \App\Enums\ProductCurrency::Usd->value
        : (old('is_usd') !== null ? filter_var(old('is_usd'), FILTER_VALIDATE_BOOL) : $product->isUsd());
    $priceValue = old('price', $product->price);
    $convertedPreview = $isUsd && \App\Support\Money::isValid($priceValue) && \App\Support\Money::isPositive($priceValue)
        ? \App\Support\Money::format(\App\Support\Money::convert($priceValue, $exchangeRate))
        : null;
    $formattedRate = \App\Support\Money::format($exchangeRate);

    $existingGallery = $editing
        ? $product->images->map(fn ($img) => ['id' => $img->id, 'url' => $img->url])->values()->all()
        : [];
    $storeLocation = trim(implode(' · ', array_filter([$store->governorate?->name_ar, $store->city])));
@endphp

<x-layouts.portal :title="$editing ? 'تعديل المنتج' : 'منتج جديد'" :subtitle="$editing ? $product->title : null" :back="route('merchant.products.index')">
    <form method="POST" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-[1fr_22rem]"
          data-product-form
          data-store-name="{{ $store->name }}"
          data-store-location="{{ $storeLocation }}"
          data-store-logo="{{ $store->logo_url ?? '' }}"
          data-existing-main-image="{{ $editing ? ($product->main_image_url ?? '') : '' }}"
          data-existing-gallery="{{ json_encode($existingGallery, JSON_UNESCAPED_UNICODE) }}"
          data-exchange-rate="{{ $exchangeRate }}"
          action="{{ $editing ? route('merchant.products.update', $product) : route('merchant.products.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="space-y-6">
            <x-card title="المعلومات الأساسية">
                <div class="space-y-5">
                    <x-form.input name="title" label="اسم المنتج" :value="$product->title" required minlength="3" maxlength="180" />
                    <x-form.textarea name="short_description" label="وصف مختصر" :value="$product->short_description" required rows="2" maxlength="500"
                                     hint="يظهر في قوائم المنتجات ونتائج البحث." />
                    <x-form.textarea name="description" label="الوصف الكامل" :value="$product->description" required rows="7" maxlength="10000" />
                </div>
            </x-card>

            <x-card title="المواصفات" :description="'اختر اسم المواصفة من القائمة وأدخل القيمة فقط، أو اختر «أخرى» لكتابة مواصفة مخصصة. حتى '.$limits['product_specifications'].' مواصفة.'">
                <div data-repeater data-max="{{ $limits['product_specifications'] }}" class="space-y-3">
                    <template>
                        @include('merchant.products._specification', ['index' => '__INDEX__', 'row' => [], 'specificationGroups' => $specificationGroups])
                    </template>

                    <div data-repeater-rows class="space-y-3">
                        @foreach ($specifications as $index => $row)
                            @include('merchant.products._specification', ['index' => $index, 'row' => $row, 'specificationGroups' => $specificationGroups])
                        @endforeach
                    </div>

                    @error('specifications')
                        <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror

                    <x-button type="button" variant="secondary" size="sm" icon="plus" data-repeater-add>إضافة مواصفة</x-button>
                </div>
            </x-card>

            <x-card title="الصور">
                <div class="space-y-6">
                    <x-form.file name="main_image" label="الصورة الرئيسية" :required="! $editing" :current="$editing ? $product->main_image_url : null"
                                 :hint="$editing ? 'اتركها فارغة للإبقاء على الصورة الحالية.' : ''" />

                    @if ($editing && $product->images->isNotEmpty())
                        <fieldset>
                            <legend class="text-sm font-medium text-stone-700">صور المعرض الحالية</legend>
                            <p class="mt-1 text-xs text-stone-500">حدّد الصور التي تريد حذفها عند الحفظ.</p>
                            <div class="mt-3 flex flex-wrap gap-3">
                                @foreach ($product->images as $image)
                                    <label class="group relative cursor-pointer">
                                        <input type="checkbox" name="remove_images[]" value="{{ $image->id }}" class="peer sr-only"
                                               @checked(in_array((string) $image->id, array_map('strval', old('remove_images', [])), true))>
                                        <img src="{{ $image->url }}" alt="" loading="lazy" class="size-24 rounded-lg border-2 border-stone-200 object-cover transition peer-checked:border-red-500 peer-checked:opacity-40 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">
                                        <span class="absolute inset-x-0 bottom-1 mx-auto hidden w-fit rounded bg-red-600 px-1.5 py-0.5 text-[10px] font-bold text-white peer-checked:block">سيُحذف</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif

                    <x-form.file name="gallery" label="صور إضافية للمعرض" multiple
                                 :hint="'اختياري، حتى '.$limits['product_gallery'].' صور للمنتج.'" />
                </div>
            </x-card>
        </div>

        <div class="space-y-6">
            <x-card title="النشر">
                <div class="space-y-5">
                    <x-form.select name="status" label="الحالة" :options="\App\Enums\ProductStatus::options()" :value="$product->status ?? \App\Enums\ProductStatus::Active" required />
                    <x-form.select name="type" label="نوع المنتج" :options="\App\Enums\ProductType::options()" :value="$product->type ?? \App\Enums\ProductType::Physical" required
                                   hint="المنتج الرقمي يُسلَّم بالتواصل المباشر مع المتجر." />
                </div>
            </x-card>

            <x-card title="السعر">
                <div class="space-y-4" data-currency-price data-exchange-rate="{{ $exchangeRate }}" data-rate-formatted="{{ $formattedRate }}">
                    <input type="hidden" name="is_usd" value="0">
                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-stone-200 bg-stone-50/70 px-3.5 py-2.5">
                        <span>
                            <span class="block text-sm font-medium text-stone-800">السعر بالدولار الأمريكي (USD)</span>
                            <span class="block text-xs text-stone-500" data-currency-hint>
                                {{ $isUsd ? 'سيظهر للمشتري تلقائيًا بالليرة السورية.' : 'السعر بالليرة السورية (ل.س).' }}
                            </span>
                        </span>
                        <span class="currency-switch">
                            <input type="checkbox" name="is_usd" value="1" role="switch" @checked($isUsd)
                                   data-currency-switch class="sr-only">
                            <span class="currency-switch-track" aria-hidden="true">
                                <span class="currency-switch-thumb"></span>
                            </span>
                        </span>
                    </label>

                    <div>
                        <label for="price" class="mb-1.5 block text-sm font-medium text-stone-700">
                            <span data-price-currency-label>{{ $isUsd ? 'السعر (USD)' : 'السعر (ل.س)' }}</span>
                            <span class="text-red-600" aria-hidden="true">*</span>
                        </label>
                        <input type="text" name="price" id="price" value="{{ old('price', $product->price) }}" required inputmode="decimal"
                               aria-invalid="{{ $errors->has('price') ? 'true' : 'false' }}" data-price-input
                               class="field-control ltr-text text-start">
                        @error('price')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div data-price-preview @class(['rounded-xl border border-brand-200 bg-brand-50/70 px-3.5 py-2.5 text-xs leading-relaxed text-brand-900', 'hidden' => ! $isUsd]) @if (! $isUsd) hidden @endif>
                        <span data-price-preview-amount class="font-semibold">
                            @if ($convertedPreview)
                                السعر بالليرة السورية: {{ $convertedPreview }} ل.س
                            @else
                                أدخل السعر بالدولار لعرض القيمة بالليرة السورية
                            @endif
                        </span>
                        <span class="text-brand-700"> (سعر الصرف اليوم: 1$ = {{ $formattedRate }} ل.س)</span>
                    </div>
                </div>
            </x-card>

            <x-card title="التنظيم">
                <div class="space-y-5">
                    <x-form.field name="category_id" label="التصنيف" required>
                        <select name="category_id" id="category_id" required
                                aria-invalid="{{ $errors->has('category_id') ? 'true' : 'false' }}"
                                class="field-control">
                            <option value="">اختر التصنيف</option>
                            @foreach ($categoryGroups as $group)
                                <optgroup label="{{ $group['label'] }}">
                                    @foreach ($group['options'] as $optionId => $optionName)
                                        <option value="{{ $optionId }}" @selected($selectedCategoryId === (string) $optionId)>{{ $optionName }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </x-form.field>
                    <p class="-mt-3 text-xs text-stone-500">
                        لم تجد التصنيف المناسب؟
                        <a href="{{ route('merchant.taxonomies.index', \App\Enums\TaxonomyType::Category) }}" class="font-medium text-brand-700 hover:underline">أضِفه إلى القائمة العامة (أساسي أو فرعي)</a>.
                    </p>

                    <x-form.input name="tags" label="الوسوم" :value="$tags" maxlength="1000"
                                  :hint="'افصل بين الوسوم بفاصلة. الوسم غير الموجود يُضاف تلقائيًا. حتى '.$limits['product_tags'].' وسوم.'" />
                    @foreach (['tag_names', 'tag_names.*'] as $key)
                        @error($key)
                            <p class="-mt-3 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    @endforeach

                    <x-form.input name="sku" label="رمز المنتج (SKU)" :value="$product->sku" ltr maxlength="64"
                                  hint="اختياري وفريد داخل متجرك. أحرف إنجليزية وأرقام و . _ -" />
                </div>
            </x-card>

            <div class="space-y-2.5">
                <button type="button" data-product-preview-open
                        class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-brand-300 bg-brand-50 px-4 py-2.5 text-sm font-semibold text-brand-900 transition hover:bg-brand-100">
                    <x-icon name="eye" class="size-4" />
                    <span>معاينة كما يراها المشتري</span>
                </button>
                <div class="flex gap-3">
                    <x-button class="flex-1" icon="check-circle">{{ $editing ? 'حفظ التعديلات' : 'إضافة المنتج' }}</x-button>
                    <x-button :href="route('merchant.products.index')" variant="secondary">إلغاء</x-button>
                </div>
            </div>
        </div>
    </form>

    {{-- Buyer-view preview modal (renders live unsaved form values safely via textContent). --}}
    <div data-product-preview-modal hidden
         class="taiga-preview-backdrop fixed inset-0 z-50 hidden items-center justify-center bg-[#081A30]/70 p-4 backdrop-blur-xs"
         role="dialog" aria-modal="true" aria-labelledby="product-preview-heading">
        <div class="taiga-preview-dialog relative flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-[#E1E5EC] bg-[#F4F6F9] shadow-2xl">
            <div class="flex items-center justify-between gap-4 border-b border-[#E1E5EC] bg-[#0F2744] px-5 py-3.5 text-white">
                <div class="flex items-center gap-2.5">
                    <x-icon name="eye" class="size-4 text-[#3DB582]" />
                    <h2 id="product-preview-heading" class="text-sm font-bold">معاينة صفحة المنتج كما تظهر للمشتري</h2>
                </div>
                <button type="button" data-product-preview-close
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-white/20">
                    <x-icon name="x" class="size-3.5" />
                    <span>إغلاق</span>
                </button>
            </div>

            <div class="overflow-y-auto p-5 sm:p-6">
                <div class="grid gap-6 md:grid-cols-[1.05fr_1fr]">
                    {{-- Gallery column --}}
                    <div class="space-y-3">
                        <div class="relative aspect-square overflow-hidden rounded-2xl border border-[#E1E5EC] bg-white">
                            <img data-preview-main-img src="" alt="" hidden class="hidden size-full object-cover">
                            <div data-preview-empty-img class="flex size-full flex-col items-center justify-center gap-2 bg-[#ECEFF4] p-6 text-center text-[#5A6678]">
                                <x-icon name="image" class="size-10 opacity-50" />
                                <p class="text-xs font-medium">لم تُختر صورة رئيسية بعد</p>
                            </div>
                        </div>
                        <div data-preview-thumbs class="flex flex-wrap gap-2"></div>
                    </div>

                    {{-- Purchase details column --}}
                    <div class="space-y-4">
                        <div class="rounded-2xl border border-[#E1E5EC] bg-white p-5 space-y-3">
                            <div class="flex flex-wrap items-center gap-2 text-xs text-[#5A6678]">
                                <span data-preview-category class="font-semibold text-[#0F2744]">—</span>
                                <span aria-hidden="true">·</span>
                                <span data-preview-type>منتج مادي</span>
                                <span data-preview-status-note hidden class="hidden font-semibold text-[#C2410C]">· مخفي عن المشترين</span>
                            </div>

                            <h3 data-preview-title class="text-xl font-bold leading-snug text-[#0F1B2D]">اسم المنتج</h3>
                            <p data-preview-short class="text-sm leading-relaxed text-[#5A6678]"></p>

                            <div class="border-t border-[#E1E5EC] pt-3">
                                <div class="flex items-baseline gap-1.5">
                                    <span data-preview-price class="text-2xl font-extrabold text-[#0F2744] tabular-nums">—</span>
                                    <span class="text-sm font-bold text-[#5A6678]">ل.س</span>
                                </div>
                                <p data-preview-usd-note hidden class="mt-1 hidden text-xs text-[#3DB582] font-medium"></p>
                            </div>

                            <div data-preview-tags-wrap hidden class="hidden pt-1 text-xs text-[#5A6678]">
                                <span class="font-semibold text-[#0F1B2D]">الوسوم: </span>
                                <span data-preview-tags></span>
                            </div>

                            <div class="rounded-xl border border-[#E1E5EC] bg-[#F4F6F9] px-3.5 py-2.5 text-xs leading-relaxed text-[#5A6678]">
                                <strong class="font-semibold text-[#0F2744]">الدفع عند الاستلام:</strong>
                                سيتواصل معك المتجر لتأكيد الطلب وترتيب التوصيل.
                            </div>

                            <button type="button" disabled class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#0F2744] px-4 py-3 text-sm font-bold text-white opacity-90">
                                <x-icon name="shopping-cart" class="size-4" />
                                <span>أضف إلى السلة (معاينة)</span>
                            </button>
                        </div>

                        {{-- Store card --}}
                        <div class="flex items-center gap-3 rounded-2xl border border-[#E1E5EC] bg-white p-4">
                            <div class="grid size-11 shrink-0 place-items-center overflow-hidden rounded-full bg-[#0F2744] text-sm font-bold text-white">
                                @if ($store->logo_url)
                                    <img src="{{ $store->logo_url }}" alt="{{ $store->name }}" class="size-full object-cover">
                                @else
                                    {{ mb_substr($store->name, 0, 1) }}
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-bold text-[#0F1B2D]">{{ $store->name }}</p>
                                @if ($storeLocation !== '')
                                    <p class="truncate text-xs text-[#5A6678]">{{ $storeLocation }}</p>
                                @endif
                            </div>
                            <span class="text-xs font-semibold text-[#3DB582]">زيارة المتجر</span>
                        </div>
                    </div>
                </div>

                {{-- Full description & specs --}}
                <div class="mt-6 grid gap-6 md:grid-cols-2">
                    <div class="rounded-2xl border border-[#E1E5EC] bg-white p-5">
                        <h4 class="text-sm font-bold text-[#0F1B2D]">الوصف الكامل</h4>
                        <p data-preview-description class="mt-2.5 whitespace-pre-line text-sm leading-relaxed text-[#5A6678]">—</p>
                    </div>

                    <div class="rounded-2xl border border-[#E1E5EC] bg-white p-5">
                        <h4 class="text-sm font-bold text-[#0F1B2D]">المواصفات</h4>
                        <div data-preview-specs class="mt-3 divide-y divide-[#E1E5EC] overflow-hidden rounded-xl border border-[#E1E5EC]"></div>
                        <p data-preview-specs-empty class="mt-2.5 text-xs text-[#929CAB]">لم تُضف مواصفات بعد.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @php($cspNonce = \Illuminate\Support\Facades\Vite::cspNonce())
    <style @if ($cspNonce) nonce="{{ $cspNonce }}" @endif>
        .currency-switch { position: relative; display: inline-flex; width: 2.75rem; height: 1.5rem; flex-shrink: 0; align-items: center; cursor: pointer; }
        .currency-switch-track { position: relative; display: block; width: 2.75rem; height: 1.5rem; border-radius: 9999px; background-color: #d6d3d1; transition: background-color 150ms ease; }
        .currency-switch-thumb { pointer-events: none; position: absolute; top: 0.125rem; inset-inline-start: 0.125rem; display: block; width: 1.25rem; height: 1.25rem; border-radius: 9999px; background-color: #ffffff; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.15); transition: inset-inline-start 150ms ease; }
        .currency-switch input:checked + .currency-switch-track { background-color: #267452; }
        .currency-switch input:checked + .currency-switch-track .currency-switch-thumb { inset-inline-start: 1.375rem; }
        .currency-switch input:focus-visible + .currency-switch-track { outline: 2px solid #369168; outline-offset: 2px; }
        [data-price-preview] { border-radius: 0.75rem; border: 1px solid #bbe0cb; background-color: #f0f9f4; padding: 0.625rem 0.875rem; font-size: 0.75rem; line-height: 1.625; color: #173d2e; }
        [data-price-preview][hidden], [data-spec-custom-wrap][hidden], [data-product-preview-modal][hidden] { display: none !important; }
        [data-product-preview-modal]:not([hidden]) { display: flex !important; }
    </style>
    <script @if ($cspNonce) nonce="{{ $cspNonce }}" @endif>
        (() => {
            if (!window.__taigaProductFormBound) {
                window.__taigaProductFormBound = true;

                const syncSpecRow = (select, shouldFocus = false) => {
                    const row = select.closest('[data-repeater-row]');
                    const wrap = row?.querySelector('[data-spec-custom-wrap]');
                    const customInput = row?.querySelector('[data-spec-custom]');
                    const valueInput = row?.querySelector('[data-spec-value]');

                    if (!wrap || !customInput) {
                        return;
                    }

                    const isCustom = select.value === '__custom__';
                    wrap.hidden = !isCustom;
                    wrap.classList.toggle('hidden', !isCustom);

                    if (isCustom) {
                        if (shouldFocus) {
                            customInput.focus();
                        }
                    } else {
                        customInput.value = '';
                        if (shouldFocus && select.value !== '') {
                            valueInput?.focus();
                        }
                    }
                };

                document.addEventListener('change', (event) => {
                    const select = event.target.closest?.('[data-spec-select]');
                    if (select) {
                        syncSpecRow(select, true);
                    }
                });

                document.querySelectorAll('[data-spec-select]').forEach((select) => syncSpecRow(select, false));

                const PRICE_PATTERN = /^\d{1,10}(?:\.\d{1,2})?$/;
                const toMinor = (value) => {
                    const trimmed = String(value ?? '').trim();
                    if (!PRICE_PATTERN.test(trimmed)) {
                        return null;
                    }
                    const [whole, fraction = ''] = trimmed.split('.');
                    return BigInt(whole) * 100n + BigInt(fraction.padEnd(2, '0'));
                };
                const formatMinor = (minor) => {
                    const whole = (minor / 100n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                    const fraction = (minor % 100n).toString().padStart(2, '0');
                    return fraction === '00' ? whole : `${whole}.${fraction}`;
                };

                const refreshCurrency = (container) => {
                    const toggle = container.querySelector('[data-currency-switch]');
                    const priceInput = container.querySelector('[data-price-input]');
                    const preview = container.querySelector('[data-price-preview]');
                    const amountEl = container.querySelector('[data-price-preview-amount]');
                    const hintEl = container.querySelector('[data-currency-hint]');
                    const labelEl = container.querySelector('[data-price-currency-label]');

                    if (!toggle || !priceInput || !preview || !amountEl) {
                        return;
                    }

                    const isUsd = toggle.checked;
                    preview.hidden = !isUsd;
                    preview.classList.toggle('hidden', !isUsd);

                    if (hintEl) {
                        hintEl.textContent = isUsd
                            ? 'سيظهر للمشتري تلقائيًا بالليرة السورية.'
                            : 'السعر بالليرة السورية (ل.س).';
                    }

                    if (labelEl) {
                        labelEl.textContent = isUsd ? 'السعر (USD)' : 'السعر (ل.س)';
                    }

                    if (!isUsd) {
                        return;
                    }

                    const priceMinor = toMinor(priceInput.value);
                    const rateMinor = toMinor(container.dataset.exchangeRate);

                    if (priceMinor === null || priceMinor <= 0n || rateMinor === null || rateMinor <= 0n) {
                        amountEl.textContent = 'أدخل السعر بالدولار لعرض القيمة بالليرة السورية';
                        return;
                    }

                    const convertedMinor = (priceMinor * rateMinor + 50n) / 100n;
                    amountEl.textContent = `السعر بالليرة السورية: ${formatMinor(convertedMinor)} ل.س`;
                };

                const onCurrencyEvent = (event) => {
                    const container = event.target.closest?.('[data-currency-price]');
                    if (container) {
                        refreshCurrency(container);
                    }
                };

                document.addEventListener('input', onCurrencyEvent);
                document.addEventListener('change', onCurrencyEvent);
                document.querySelectorAll('[data-currency-price]').forEach(refreshCurrency);
            }

            if (window.__taigaProductPreviewBound) {
                return;
            }
            window.__taigaProductPreviewBound = true;

            const PRICE_PATTERN = /^\d{1,10}(?:\.\d{1,2})?$/;
            const toMinor = (value) => {
                const trimmed = String(value ?? '').trim();
                if (!PRICE_PATTERN.test(trimmed)) return null;
                const [whole, fraction = ''] = trimmed.split('.');
                return BigInt(whole) * 100n + BigInt(fraction.padEnd(2, '0'));
            };
            const formatMinor = (minor) => {
                const whole = (minor / 100n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                const fraction = (minor % 100n).toString().padStart(2, '0');
                return fraction === '00' ? whole : `${whole}.${fraction}`;
            };

            let activeObjectUrls = [];
            const revokeUrls = () => {
                activeObjectUrls.forEach((url) => URL.revokeObjectURL(url));
                activeObjectUrls = [];
            };

            const closeModal = () => {
                const modal = document.querySelector('[data-product-preview-modal]');
                if (!modal) return;
                modal.hidden = true;
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
                revokeUrls();
            };

            const openModal = () => {
                const form = document.querySelector('[data-product-form]');
                const modal = document.querySelector('[data-product-preview-modal]');
                if (!form || !modal) return;

                revokeUrls();

                // Title & descriptions
                const title = form.querySelector('#title')?.value?.trim() || 'اسم المنتج';
                const shortDesc = form.querySelector('#short_description')?.value?.trim() || 'لم يُكتب وصف مختصر بعد.';
                const fullDesc = form.querySelector('#description')?.value?.trim() || 'لم يُكتب وصف تفصيلي بعد.';
                modal.querySelector('[data-preview-title]').textContent = title;
                modal.querySelector('[data-preview-short]').textContent = shortDesc;
                modal.querySelector('[data-preview-description]').textContent = fullDesc;

                // Category (with optgroup parent label when available)
                const catSelect = form.querySelector('#category_id');
                const selectedOpt = catSelect?.selectedOptions?.[0];
                let categoryText = 'بدون تصنيف';
                if (selectedOpt && selectedOpt.value) {
                    const groupLabel = selectedOpt.parentElement?.tagName === 'OPTGROUP' ? selectedOpt.parentElement.label : '';
                    categoryText = groupLabel && selectedOpt.textContent !== groupLabel
                        ? `${groupLabel} › ${selectedOpt.textContent}`
                        : selectedOpt.textContent;
                }
                modal.querySelector('[data-preview-category]').textContent = categoryText;

                // Type & Status
                const typeSelect = form.querySelector('#type');
                modal.querySelector('[data-preview-type]').textContent = typeSelect?.selectedOptions?.[0]?.textContent || 'منتج مادي';
                const statusSelect = form.querySelector('#status');
                const statusNote = modal.querySelector('[data-preview-status-note]');
                const isInactive = statusSelect?.value === 'inactive';
                statusNote.hidden = !isInactive;
                statusNote.classList.toggle('hidden', !isInactive);

                // Price (converted to SYP when USD switch is on)
                const isUsd = Boolean(form.querySelector('[data-currency-switch]')?.checked);
                const rawPrice = form.querySelector('[data-price-input]')?.value?.trim() || '';
                const priceMinor = toMinor(rawPrice);
                const rateMinor = toMinor(form.dataset.exchangeRate);
                const priceEl = modal.querySelector('[data-preview-price]');
                const usdNoteEl = modal.querySelector('[data-preview-usd-note]');

                if (priceMinor !== null && priceMinor > 0n) {
                    if (isUsd && rateMinor !== null && rateMinor > 0n) {
                        const convertedMinor = (priceMinor * rateMinor + 50n) / 100n;
                        priceEl.textContent = formatMinor(convertedMinor);
                        usdNoteEl.textContent = `مُدخَل بالدولار (${formatMinor(priceMinor)}$) ويظهر للمشتري بالليرة السورية`;
                        usdNoteEl.hidden = false;
                        usdNoteEl.classList.remove('hidden');
                    } else {
                        priceEl.textContent = formatMinor(priceMinor);
                        usdNoteEl.hidden = true;
                        usdNoteEl.classList.add('hidden');
                    }
                } else {
                    priceEl.textContent = '—';
                    usdNoteEl.hidden = true;
                    usdNoteEl.classList.add('hidden');
                }

                // Tags
                const tagsRaw = form.querySelector('#tags')?.value?.trim() || '';
                const tagsList = tagsRaw.split(/[,،\n]+/).map((t) => t.trim()).filter(Boolean);
                const tagsWrap = modal.querySelector('[data-preview-tags-wrap]');
                const tagsEl = modal.querySelector('[data-preview-tags]');
                if (tagsList.length > 0) {
                    tagsEl.textContent = tagsList.join(' · ');
                    tagsWrap.hidden = false;
                    tagsWrap.classList.remove('hidden');
                } else {
                    tagsWrap.hidden = true;
                    tagsWrap.classList.add('hidden');
                }

                // Specifications
                const specsContainer = modal.querySelector('[data-preview-specs]');
                const specsEmpty = modal.querySelector('[data-preview-specs-empty]');
                specsContainer.replaceChildren();
                const specRows = [];
                form.querySelectorAll('[data-repeater-row]').forEach((row) => {
                    const select = row.querySelector('[data-spec-select]');
                    const customInput = row.querySelector('[data-spec-custom]');
                    const valueInput = row.querySelector('[data-spec-value]');
                    const name = select?.value === '__custom__'
                        ? (customInput?.value?.trim() || '')
                        : (select?.value?.trim() || '');
                    const val = valueInput?.value?.trim() || '';
                    if (name && val) {
                        specRows.push([name, val]);
                    }
                });

                if (specRows.length > 0) {
                    specsContainer.hidden = false;
                    specsEmpty.hidden = true;
                    specRows.forEach(([name, val], idx) => {
                        const item = document.createElement('div');
                        item.className = `flex items-center justify-between gap-4 px-3.5 py-2.5 text-xs ${idx % 2 === 0 ? 'bg-[#F4F6F9]' : 'bg-white'}`;
                        const k = document.createElement('span');
                        k.className = 'font-medium text-[#5A6678]';
                        k.textContent = name;
                        const v = document.createElement('span');
                        v.className = 'font-bold text-[#0F1B2D]';
                        v.textContent = val;
                        item.append(k, v);
                        specsContainer.append(item);
                    });
                } else {
                    specsContainer.hidden = true;
                    specsEmpty.hidden = false;
                }

                // Images (main + existing non-removed gallery + newly chosen gallery files)
                const imageUrls = [];
                const mainFile = form.querySelector('#main_image')?.files?.[0];
                if (mainFile) {
                    const u = URL.createObjectURL(mainFile);
                    activeObjectUrls.push(u);
                    imageUrls.push(u);
                } else if (form.dataset.existingMainImage) {
                    imageUrls.push(form.dataset.existingMainImage);
                }

                const removedIds = new Set(
                    Array.from(form.querySelectorAll('input[name="remove_images[]"]:checked')).map((el) => String(el.value)),
                );
                try {
                    const existingGallery = JSON.parse(form.dataset.existingGallery || '[]');
                    existingGallery.forEach((img) => {
                        if (img?.url && !removedIds.has(String(img.id))) {
                            imageUrls.push(img.url);
                        }
                    });
                } catch {}

                const galleryFiles = form.querySelector('#gallery')?.files || [];
                Array.from(galleryFiles).forEach((file) => {
                    const u = URL.createObjectURL(file);
                    activeObjectUrls.push(u);
                    imageUrls.push(u);
                });

                const mainImgEl = modal.querySelector('[data-preview-main-img]');
                const emptyImgEl = modal.querySelector('[data-preview-empty-img]');
                const thumbsEl = modal.querySelector('[data-preview-thumbs]');
                thumbsEl.replaceChildren();

                const selectImage = (url) => {
                    mainImgEl.src = url;
                    mainImgEl.alt = title;
                    mainImgEl.hidden = false;
                    mainImgEl.classList.remove('hidden');
                    emptyImgEl.hidden = true;
                    emptyImgEl.classList.add('hidden');
                };

                if (imageUrls.length > 0) {
                    selectImage(imageUrls[0]);
                    if (imageUrls.length > 1) {
                        imageUrls.forEach((url, idx) => {
                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = `size-16 overflow-hidden rounded-xl border-2 transition cursor-pointer ${idx === 0 ? 'border-[#0F2744]' : 'border-[#E1E5EC]'}`;
                            const thumb = document.createElement('img');
                            thumb.src = url;
                            thumb.alt = `${title} (${idx + 1})`;
                            thumb.className = 'size-full object-cover';
                            btn.append(thumb);
                            btn.addEventListener('click', () => {
                                selectImage(url);
                                thumbsEl.querySelectorAll('button').forEach((b) => {
                                    b.classList.remove('border-[#0F2744]');
                                    b.classList.add('border-[#E1E5EC]');
                                });
                                btn.classList.remove('border-[#E1E5EC]');
                                btn.classList.add('border-[#0F2744]');
                            });
                            thumbsEl.append(btn);
                        });
                    }
                } else {
                    mainImgEl.src = '';
                    mainImgEl.hidden = true;
                    mainImgEl.classList.add('hidden');
                    emptyImgEl.hidden = false;
                    emptyImgEl.classList.remove('hidden');
                }

                modal.hidden = false;
                modal.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
                modal.querySelector('[data-product-preview-close]')?.focus();
            };

            document.addEventListener('click', (event) => {
                if (event.target.closest?.('[data-product-preview-open]')) {
                    openModal();
                    return;
                }
                if (event.target.closest?.('[data-product-preview-close]')) {
                    closeModal();
                    return;
                }
                const modal = document.querySelector('[data-product-preview-modal]');
                if (modal && !modal.hidden && event.target === modal) {
                    closeModal();
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeModal();
                }
            });
        })();
    </script>
</x-layouts.portal>
