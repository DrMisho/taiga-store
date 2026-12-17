@php
    $editing = $product->exists;
    $limits = config('marketplace.limits');

    // After a failed submit show what was typed; otherwise what is stored.
    $specifications = old('specifications', $product->specifications ?? []);
    $tags = old('tags', $editing ? $product->tags->pluck('name')->implode('، ') : '');

    $isUsd = old('currency') !== null
        ? old('currency') === \App\Enums\ProductCurrency::Usd->value
        : (old('is_usd') !== null ? filter_var(old('is_usd'), FILTER_VALIDATE_BOOL) : $product->isUsd());
    $priceValue = old('price', $product->price);
    $convertedPreview = $isUsd && \App\Support\Money::isValid($priceValue) && \App\Support\Money::isPositive($priceValue)
        ? \App\Support\Money::format(\App\Support\Money::convert($priceValue, $exchangeRate))
        : null;
    $formattedRate = \App\Support\Money::format($exchangeRate);
@endphp

<x-layouts.portal :title="$editing ? 'تعديل المنتج' : 'منتج جديد'" :subtitle="$editing ? $product->title : null" :back="route('merchant.products.index')">
    <form method="POST" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-[1fr_22rem]"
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
                    <x-form.select name="category_id" label="التصنيف" :options="$categories" :value="$product->category_id" required placeholder="اختر التصنيف">
                    </x-form.select>
                    <p class="-mt-3 text-xs text-stone-500">
                        لم تجد التصنيف المناسب؟
                        <a href="{{ route('merchant.taxonomies.index', \App\Enums\TaxonomyType::Category) }}" class="font-medium text-brand-700 hover:underline">أضِفه إلى القائمة العامة</a>.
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

            <div class="flex gap-3">
                <x-button class="flex-1" icon="check-circle">{{ $editing ? 'حفظ التعديلات' : 'إضافة المنتج' }}</x-button>
                <x-button :href="route('merchant.products.index')" variant="secondary">إلغاء</x-button>
            </div>
        </div>
    </form>

    @php($cspNonce = \Illuminate\Support\Facades\Vite::cspNonce())
    <style @if ($cspNonce) nonce="{{ $cspNonce }}" @endif>
        .currency-switch { position: relative; display: inline-flex; width: 2.75rem; height: 1.5rem; flex-shrink: 0; align-items: center; cursor: pointer; }
        .currency-switch-track { position: relative; display: block; width: 2.75rem; height: 1.5rem; border-radius: 9999px; background-color: #d6d3d1; transition: background-color 150ms ease; }
        .currency-switch-thumb { pointer-events: none; position: absolute; top: 0.125rem; inset-inline-start: 0.125rem; display: block; width: 1.25rem; height: 1.25rem; border-radius: 9999px; background-color: #ffffff; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.15); transition: inset-inline-start 150ms ease; }
        .currency-switch input:checked + .currency-switch-track { background-color: #267452; }
        .currency-switch input:checked + .currency-switch-track .currency-switch-thumb { inset-inline-start: 1.375rem; }
        .currency-switch input:focus-visible + .currency-switch-track { outline: 2px solid #369168; outline-offset: 2px; }
        [data-price-preview] { border-radius: 0.75rem; border: 1px solid #bbe0cb; background-color: #f0f9f4; padding: 0.625rem 0.875rem; font-size: 0.75rem; line-height: 1.625; color: #173d2e; }
        [data-price-preview][hidden], [data-spec-custom-wrap][hidden] { display: none !important; }
    </style>
    <script @if ($cspNonce) nonce="{{ $cspNonce }}" @endif>
        (() => {
            if (window.__taigaProductFormBound) {
                return;
            }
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
        })();
    </script>
</x-layouts.portal>
