@php
    $isAdmin = $portal === \App\Enums\Portal::Admin;
    $singular = $type->singular();
@endphp

<x-layouts.portal :title="$type->plural()"
                  :subtitle="$isAdmin
                      ? 'القائمة العامة المشتركة بين جميع المتاجر. التعطيل يخفي العنصر عن الاختيار دون حذف ما يستخدمه.'
                      : 'القائمة العامة المشتركة بين جميع المتاجر. ابحث أولًا، وأضف عنصرًا جديدًا فقط إن لم تجده.'">
    <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
        <div class="space-y-4">
            <x-filters search placeholder="ابحث بالاسم...">
                @if ($isAdmin)
                    <x-filter-select name="active" label="الحالة" :options="['1' => 'مفعّل', '0' => 'معطّل']" />
                @endif
            </x-filters>

            <x-table :rows="$entries" :empty="'لا توجد نتائج في '.$type->plural().'.'" :empty-icon="$type === \App\Enums\TaxonomyType::Tag ? 'tag' : 'grid'">
                <x-slot:head>
                    <th>الاسم</th>
                    @if ($isAdmin)
                        <th>الحالة</th>
                        <th>تاريخ الإضافة</th>
                        <th class="w-px"><span class="sr-only">إجراءات</span></th>
                    @endif
                </x-slot:head>

                @foreach ($entries as $entry)
                    <tr>
                        @if ($isAdmin)
                            <td>
                                <form method="POST" action="{{ route('admin.taxonomies.update', [$type, $entry]) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <label for="name-{{ $entry->id }}" class="sr-only">اسم {{ $singular }}</label>
                                    <input type="text" name="name" id="name-{{ $entry->id }}" value="{{ $entry->name }}" required minlength="2" maxlength="80" class="field-control max-w-xs py-1.5">
                                    <x-button variant="ghost" size="sm" icon="check-circle">حفظ</x-button>
                                </form>
                            </td>
                            <td>
                                <x-badge :tone="$entry->is_active ? 'success' : 'neutral'">{{ $entry->is_active ? 'مفعّل' : 'معطّل' }}</x-badge>
                            </td>
                            <td><x-date :value="$entry->created_at" :time="false" /></td>
                            <td>
                                <x-action :action="route('admin.taxonomies.toggle', [$type, $entry])"
                                          :variant="$entry->is_active ? 'danger-outline' : 'secondary'"
                                          :confirm="$entry->is_active ? 'سيختفي «'.$entry->name.'» من قوائم الاختيار. المنتجات الحالية لا تُحذف. متابعة؟' : null">
                                    {{ $entry->is_active ? 'تعطيل' : 'تفعيل' }}
                                </x-action>
                            </td>
                        @else
                            <td class="font-medium text-stone-900">{{ $entry->name }}</td>
                        @endif
                    </tr>
                @endforeach
            </x-table>
        </div>

        <x-card :title="'إضافة '.$singular" class="self-start"
                description="الأسماء فريدة: إن كان الاسم موجودًا (ولو باختلاف الهمزات أو المسافات) فسيُستخدم الموجود.">
            <form method="POST" action="{{ route($portal->route('taxonomies.store'), $type) }}" class="space-y-4">
                @csrf
                <x-form.input name="name" :label="'اسم '.$singular" required minlength="2" maxlength="80" />
                <x-button icon="plus" class="w-full">إضافة</x-button>
            </form>
        </x-card>
    </div>
</x-layouts.portal>
