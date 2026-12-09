@php
    $editing = $product->exists;
    $limits = config('marketplace.limits');

    // After a failed submit show what was typed; otherwise what is stored.
    $specifications = old('specifications', $product->specifications ?? []);
    $tags = old('tags', $editing ? $product->tags->pluck('name')->implode('، ') : '');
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

            <x-card title="المواصفات" :description="'أزواج «الخاصية / القيمة» مثل: اللون / أزرق. حتى '.$limits['product_specifications'].' مواصفة.'">
                <div data-repeater data-max="{{ $limits['product_specifications'] }}" class="space-y-3">
                    <template>
                        @include('merchant.products._specification', ['index' => '__INDEX__', 'row' => []])
                    </template>

                    <div data-repeater-rows class="space-y-3">
                        @foreach ($specifications as $index => $row)
                            @include('merchant.products._specification', ['index' => $index, 'row' => $row])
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
                <div class="space-y-5">
                    <x-form.input name="price" label="السعر الأساسي" :value="$product->price" required ltr inputmode="decimal" />
                    <x-form.input name="sale_price" label="سعر العرض" :value="$product->sale_price" ltr inputmode="decimal"
                                  hint="اختياري، ويجب أن يكون أقل من السعر الأساسي." />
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
</x-layouts.portal>
