<x-layouts.storefront title="المفضلة">
    <div class="space-y-6">
        <div class="flex flex-wrap items-baseline justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-[#0F1B2D]">المنتجات المفضلة</h1>
                <p class="mt-0.5 text-xs text-[#5A6678]">المنتجات التي قمت بحفظها للرجوع إليها لاحقًا.</p>
            </div>
            <a href="{{ route('storefront.products.index') }}" class="text-sm font-semibold text-[#3DB582] hover:text-[#0F2744]">تصفّح المنتجات</a>
        </div>

        @if ($products->isEmpty())
            <div class="rounded-2xl border border-[#E1E5EC] bg-white p-12 text-center">
                <x-icon name="heart" class="mx-auto size-10 text-[#929CAB]" />
                <p class="mt-3 text-base font-bold text-[#0F1B2D]">قائمة المفضلة فارغة</p>
                <p class="mt-1 text-xs text-[#5A6678]">انقر على أيقونة القلب في أي منتج لإضافته هنا.</p>
                <a href="{{ route('storefront.products.index') }}" class="mt-5 inline-flex rounded-xl bg-[#0F2744] px-5 py-2.5 text-sm font-bold text-white">استكشف المنتجات</a>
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
