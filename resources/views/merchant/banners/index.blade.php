@php($canSell = auth()->user()->store->canSell())

<x-layouts.portal title="بانرات العروض"
                  :subtitle="'تظهر في الصفحة الرئيسية للتطبيق وتقود إلى منتجك. الحد الأقصى '.$limit.' بانرات فعّالة للمتجر.'">
    <x-slot:actions>
        <x-badge :tone="$activeCount >= $limit ? 'warning' : 'success'" class="px-3.5 py-1.5 text-sm">
            {{ $activeCount }} من {{ $limit }} فعّالة
        </x-badge>
    </x-slot:actions>

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div>
            @if ($banners->isEmpty())
                <x-card>
                    <x-empty-state title="لا توجد بانرات بعد." icon="image">
                        أضف بانرًا لمنتج من متجرك ليظهر للمشترين في الصفحة الرئيسية.
                    </x-empty-state>
                </x-card>
            @else
                <div class="grid gap-5 sm:grid-cols-2">
                    @foreach ($banners as $banner)
                        <x-card flush>
                            <img src="{{ $banner->image_url }}" alt="" loading="lazy" class="aspect-[16/7] w-full object-cover">
                            <div class="space-y-3 p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <p class="min-w-0 truncate text-sm font-semibold text-stone-900">{{ $banner->product?->title ?? 'منتج محذوف' }}</p>
                                    @if ($banner->disabled_by_admin)
                                        <x-badge tone="danger">معطّل من الإدارة</x-badge>
                                    @else
                                        <x-badge :tone="$banner->is_active ? 'success' : 'neutral'">{{ $banner->is_active ? 'فعّال' : 'متوقف' }}</x-badge>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    @unless ($banner->disabled_by_admin)
                                        <x-action :action="route('merchant.banners.update', $banner)" method="PUT" :disabled="! $canSell">
                                            {{ $banner->is_active ? 'إيقاف' : 'تفعيل' }}
                                        </x-action>
                                    @endunless
                                    <x-action :action="route('merchant.banners.destroy', $banner)" method="DELETE" variant="danger-outline" icon="trash"
                                              confirm="سيُحذف البانر نهائيًا. متابعة؟" :disabled="! $canSell">
                                        حذف
                                    </x-action>
                                </div>
                            </div>
                        </x-card>
                    @endforeach
                </div>

                @if ($banners->hasPages())
                    <div class="mt-5">{{ $banners->links() }}</div>
                @endif
            @endif
        </div>

        <x-card title="بانر جديد" class="self-start">
            @if ($products->isEmpty())
                <p class="text-sm leading-relaxed text-stone-600">تحتاج إلى منتج فعّال واحد على الأقل لإنشاء بانر.</p>
            @else
                <form method="POST" action="{{ route('merchant.banners.store') }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf
                    <x-form.select name="product_id" label="المنتج المرتبط" :options="$products" required placeholder="اختر المنتج"
                                   hint="عند الضغط على البانر ينتقل المشتري إلى هذا المنتج." />
                    <x-form.file name="image" label="صورة البانر" required hint="يُفضَّل مقاس عريض (16:7)." />
                    <x-form.checkbox name="is_active" label="تفعيل البانر مباشرة" :checked="old('is_active', $activeCount < $limit)" />
                    <x-button icon="plus" class="w-full" :disabled="! $canSell">إضافة البانر</x-button>
                </form>
            @endif
        </x-card>
    </div>
</x-layouts.portal>
