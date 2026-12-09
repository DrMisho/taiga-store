@php($buyersOnly = request('role') === \App\Enums\UserRole::Buyer->value)

<x-layouts.portal :title="$buyersOnly ? 'المشترون' : 'المستخدمون'"
                  subtitle="حسابات المنصة. يمكن تعليق الحساب أو إعادة تنشيطه؛ الأدوار لا تُعدَّل من هنا.">
    <x-filters search placeholder="الاسم أو البريد أو الهاتف (يبدأ بـ)...">
        <x-filter-select name="role" label="الدور" :options="\App\Enums\UserRole::options()" />
        <x-filter-select name="status" label="الحالة" :options="\App\Enums\UserStatus::options()" />
    </x-filters>

    <x-table :rows="$users" empty="لا توجد حسابات مطابقة." empty-icon="users">
        <x-slot:head>
            <th>الاسم</th>
            <th>البريد الإلكتروني</th>
            <th>الهاتف</th>
            <th>الدور</th>
            <th>الحالة</th>
            <th>تاريخ التسجيل</th>
            <th class="w-px"><span class="sr-only">إجراءات</span></th>
        </x-slot:head>

        @foreach ($users as $user)
            <tr>
                <td class="font-semibold text-stone-900">{{ $user->name }}</td>
                <td class="ltr-text text-start">{{ $user->email }}</td>
                <td class="ltr-text text-start">{{ $user->phone }}</td>
                <td><x-badge :status="$user->role" /></td>
                <td><x-badge :status="$user->status" /></td>
                <td><x-date :value="$user->created_at" :time="false" /></td>
                <td><x-button :href="route('admin.users.show', $user)" variant="ghost" size="sm" icon="eye">عرض</x-button></td>
            </tr>
        @endforeach
    </x-table>
</x-layouts.portal>
