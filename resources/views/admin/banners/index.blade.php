<x-layouts.portal title="بانرات العروض" subtitle="بانرات جميع المتاجر. البانر الذي تعطّله الإدارة لا يستطيع التاجر إعادة تفعيله حتى رفع الحظر.">
    <x-filters>
        <x-filter-select name="state" label="الحالة" :options="['active' => 'ظاهر للمشترين', 'blocked' => 'معطّل من الإدارة']" />
        @if (request()->filled('store_id'))
            <input type="hidden" name="store_id" value="{{ request()->integer('store_id') }}">
        @endif
    </x-filters>

    @if ($banners->isEmpty())
        <x-card>
            <x-empty-state title="لا توجد بانرات مطابقة." icon="image" />
        </x-card>
    @else
        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($banners as $banner)
                <x-card flush>
                    <img src="{{ $banner->image_url }}" alt="" loading="lazy" class="aspect-[16/7] w-full object-cover">
                    <div class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('admin.stores.show', $banner->store_id) }}" class="block truncate text-sm font-semibold text-stone-900 hover:text-brand-700">{{ $banner->store->name }}</a>
                                <p class="truncate text-xs text-stone-500">{{ $banner->product?->title ?? 'منتج محذوف' }}</p>
                            </div>
                            @if ($banner->disabled_by_admin)
                                <x-badge tone="danger">معطّل من الإدارة</x-badge>
                            @else
                                <x-badge :tone="$banner->is_active ? 'success' : 'neutral'">{{ $banner->is_active ? 'فعّال' : 'أوقفه التاجر' }}</x-badge>
                            @endif
                        </div>

                        @if ($banner->disabled_by_admin)
                            <x-action :action="route('admin.banners.allow', $banner)" icon="check-circle"
                                      confirm="سيتمكن التاجر من إعادة تفعيل هذا البانر. متابعة؟">
                                رفع الحظر
                            </x-action>
                        @else
                            <x-action :action="route('admin.banners.disable', $banner)" variant="danger-outline" icon="slash"
                                      confirm="سيُخفى البانر عن المشترين ولن يستطيع التاجر إعادة تفعيله. متابعة؟">
                                تعطيل البانر
                            </x-action>
                        @endif
                    </div>
                </x-card>
            @endforeach
        </div>

        @if ($banners->hasPages())
            {{ $banners->links() }}
        @endif
    @endif
</x-layouts.portal>
