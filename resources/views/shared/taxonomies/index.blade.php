@php
    $isAdmin = $portal === \App\Enums\Portal::Admin;
    $isCategory = $type === \App\Enums\TaxonomyType::Category;
    $singular = $type->singular();
    $parentFilterOptions = ['roots' => 'التصنيفات الأساسية فقط'] + $parentCategories;
@endphp

<x-layouts.portal :title="$type->plural()"
                  :subtitle="$isAdmin
                      ? 'القائمة العامة المشتركة بين جميع المتاجر. التعطيل يخفي العنصر عن الاختيار دون حذف ما يستخدمه.'
                      : 'القائمة العامة المشتركة بين جميع المتاجر. يمكنك إضافة تصنيف أساسي أو فرعي جديد إذا لم تجده.'">
    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-4">
            <x-filters search placeholder="ابحث بالاسم...">
                @if ($isCategory)
                    <x-filter-select name="parent_id" label="التصنيف الأساسي" :options="$parentFilterOptions" />
                @endif
                @if ($isAdmin)
                    <x-filter-select name="active" label="الحالة" :options="['1' => 'مفعّل', '0' => 'معطّل']" />
                @endif
            </x-filters>

            <x-table :rows="$entries" :empty="'لا توجد نتائج في '.$type->plural().'.'" :empty-icon="$type === \App\Enums\TaxonomyType::Tag ? 'tag' : 'grid'">
                <x-slot:head>
                    <th>الاسم</th>
                    @if ($isCategory)
                        <th>المستوى / التصنيف الأساسي</th>
                    @endif
                    @if ($isAdmin)
                        <th>الحالة</th>
                        <th>تاريخ الإضافة</th>
                        <th class="w-px"><span class="sr-only">إجراءات</span></th>
                    @endif
                </x-slot:head>

                @foreach ($entries as $entry)
                    @php
                        $isChild = $isCategory && $entry->parent_id !== null;
                        $hasChildren = $isCategory && ($entry->children_count ?? 0) > 0;
                    @endphp
                    <tr>
                        @if ($isAdmin)
                            <td>
                                <form method="POST" action="{{ route('admin.taxonomies.update', [$type, $entry]) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <label for="name-{{ $entry->id }}" class="sr-only">اسم {{ $singular }}</label>
                                    <input type="text" name="name" id="name-{{ $entry->id }}" value="{{ $entry->name }}" required minlength="2" maxlength="80" class="field-control max-w-xs py-1.5">
                                    @if ($isCategory)
                                        <label for="parent-{{ $entry->id }}" class="sr-only">التصنيف الأساسي</label>
                                        <select name="parent_id" id="parent-{{ $entry->id }}" class="field-control max-w-44 py-1.5 text-xs" @disabled($hasChildren)>
                                            <option value="">تصنيف أساسي</option>
                                            @foreach ($parentCategories as $parentId => $parentName)
                                                @if ((int) $parentId !== (int) $entry->id)
                                                    <option value="{{ $parentId }}" @selected((int) $entry->parent_id === (int) $parentId)>{{ $parentName }}</option>
                                                @endif
                                            @endforeach
                                        </select>
                                    @endif
                                    <x-button variant="ghost" size="sm" icon="check-circle">حفظ</x-button>
                                </form>
                            </td>
                            @if ($isCategory)
                                <td class="whitespace-nowrap">
                                    @if ($isChild)
                                        <span class="text-xs text-stone-600">فرعي تحت: <strong class="font-semibold text-stone-900">{{ $entry->parent?->name ?? '—' }}</strong></span>
                                    @else
                                        <x-badge tone="info">تصنيف أساسي ({{ $entry->children_count ?? 0 }} فرعي)</x-badge>
                                    @endif
                                </td>
                            @endif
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
                            <td class="font-medium text-stone-900">
                                @if ($isChild)
                                    <span class="me-1.5 text-stone-400" aria-hidden="true">↳</span>
                                @endif
                                {{ $entry->name }}
                            </td>
                            @if ($isCategory)
                                <td class="whitespace-nowrap text-xs text-stone-600">
                                    @if ($isChild)
                                        فرعي تحت: <strong class="font-semibold text-stone-800">{{ $entry->parent?->name ?? '—' }}</strong>
                                    @else
                                        <x-badge tone="info">تصنيف أساسي</x-badge>
                                    @endif
                                </td>
                            @endif
                        @endif
                    </tr>
                @endforeach
            </x-table>
        </div>

        <x-card :title="'إضافة '.$singular" class="self-start"
                :description="$isCategory
                    ? 'اترك التصنيف الأساسي فارغًا لإضافة تصنيف أساسي جديد، أو اختر تصنيفًا أساسيًا لإضافة تصنيف فرعي تحته.'
                    : 'الأسماء فريدة: إن كان الاسم موجودًا (ولو باختلاف الهمزات أو المسافات) فسيُستخدم الموجود.'">
            <form method="POST" action="{{ route($portal->route('taxonomies.store'), $type) }}" class="space-y-4">
                @csrf
                @if ($isCategory)
                    <x-form.select name="parent_id" label="التصنيف الأساسي (اختياري)" :options="$parentCategories" placeholder="— تصنيف أساسي (بدون أب) —"
                                   hint="اختر تصنيفًا أساسيًا لإضافة تصنيف فرعي تحته، أو اتركه فارغًا لإنشاء تصنيف أساسي." />
                @endif
                <x-form.input name="name" :label="$isCategory ? 'اسم التصنيف (أساسي أو فرعي)' : 'اسم '.$singular" required minlength="2" maxlength="80" />
                <x-button icon="plus" class="w-full">إضافة</x-button>
            </form>
        </x-card>
    </div>
</x-layouts.portal>
