<x-layouts.portal title="المنتجات" subtitle="منتجات متجرك. المنتج غير الفعّال لا يظهر للمشترين.">
    <x-slot:actions>
        <x-button :href="route('merchant.products.create')" icon="plus">منتج جديد</x-button>
    </x-slot:actions>

    <x-filters search placeholder="اسم المنتج أو رمز SKU...">
        <x-filter-select name="category_id" label="التصنيف" :options="$categories" />
        <x-filter-select name="type" label="النوع" :options="\App\Enums\ProductType::options()" />
        <x-filter-select name="status" label="الحالة" :options="\App\Enums\ProductStatus::options()" />
    </x-filters>

    <x-table :rows="$products" empty="لا توجد منتجات." empty-icon="box">
        <x-slot:emptyHint>أضف أول منتج ليظهر في واجهة المتجر للمشترين.</x-slot:emptyHint>
        <x-slot:emptyAction>
            <x-button :href="route('merchant.products.create')" icon="plus">إضافة منتج</x-button>
        </x-slot:emptyAction>

        <x-slot:head>
            <th>المنتج</th>
            <th>التصنيف</th>
            <th>النوع</th>
            <th>السعر</th>
            <th>الحالة</th>
            <th class="w-px"><span class="sr-only">إجراءات</span></th>
        </x-slot:head>

        @foreach ($products as $product)
            <tr>
                <td>
                    <div class="flex items-center gap-3">
                        <img src="{{ $product->main_image_url }}" alt="" loading="lazy" class="size-12 shrink-0 rounded-lg border border-stone-200 object-cover">
                        <div class="min-w-0">
                            <a href="{{ route('merchant.products.edit', $product) }}" class="block max-w-xs truncate font-semibold text-stone-900 hover:text-brand-700">{{ $product->title }}</a>
                            @if ($product->sku)
                                <span class="ltr-text block text-start text-xs text-stone-500">{{ $product->sku }}</span>
                            @endif
                        </div>
                    </div>
                </td>
                <td>{{ $product->category->fullLabel() }}</td>
                <td><x-badge :status="$product->type" /></td>
                <td>
                    @if ($product->isUsd())
                        <span class="block font-semibold text-stone-900"><x-money :amount="$product->price" :currency="$product->currency->value" /></span>
                        <span class="block text-xs text-stone-500">≈ <x-money :amount="$product->effective_price" /></span>
                    @else
                        <span class="font-semibold text-stone-900"><x-money :amount="$product->price" /></span>
                    @endif
                </td>
                <td><x-badge :status="$product->status" /></td>
                <td>
                    <div class="flex items-center gap-1">
                        <x-button :href="route('merchant.products.edit', $product)" variant="ghost" size="sm" icon="edit">تعديل</x-button>
                        <x-action :action="route('merchant.products.destroy', $product)" method="DELETE" variant="ghost" icon="trash"
                                  class="text-red-600 hover:bg-red-50 hover:text-red-700"
                                  :confirm="'سيُحذف «'.$product->title.'» مع بانراته، وتبقى الطلبات السابقة كما هي. متابعة؟'">
                            حذف
                        </x-action>
                    </div>
                </td>
            </tr>
        @endforeach
    </x-table>
</x-layouts.portal>
