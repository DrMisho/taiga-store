@php($isAdmin = $portal === \App\Enums\Portal::Admin)

<x-layouts.portal title="الدعم والشكاوى"
                  :subtitle="$isAdmin ? 'تذاكر المشترين والتجار. الرد يصل لصاحب التذكرة فقط.' : 'تواصل مع إدارة المنصة وتابع الردود.'">
    @unless ($isAdmin)
        <x-slot:actions>
            <x-button :href="route('merchant.tickets.create')" icon="plus">تذكرة جديدة</x-button>
        </x-slot:actions>
    @endunless

    <x-filters>
        <x-filter-select name="status" label="الحالة" :options="\App\Enums\TicketStatus::options()" />
        <x-filter-select name="type" label="النوع" :options="\App\Enums\TicketType::options()" />
        @if ($isAdmin)
            <x-filter-select name="role" label="المرسِل" :options="['buyer' => 'مشترٍ', 'merchant' => 'تاجر']" />
        @endif
    </x-filters>

    <x-table :rows="$tickets" empty="لا توجد تذاكر." empty-icon="message">
        @unless ($isAdmin)
            <x-slot:emptyHint>عند حاجتك إلى مساعدة أو تقديم شكوى، افتح تذكرة وسيرد عليك فريق الإدارة.</x-slot:emptyHint>
        @endunless

        <x-slot:head>
            <th>الرقم</th>
            <th>الموضوع</th>
            @if ($isAdmin) <th>المرسِل</th> @endif
            <th>النوع</th>
            <th>الحالة</th>
            <th>آخر تحديث</th>
            <th class="w-px"><span class="sr-only">إجراءات</span></th>
        </x-slot:head>

        @foreach ($tickets as $ticket)
            <tr>
                <td class="ltr-text text-start tabular-nums text-stone-500">#{{ $ticket->id }}</td>
                <td class="max-w-xs truncate font-medium text-stone-900">{{ $ticket->subject }}</td>
                @if ($isAdmin)
                    <td>
                        <span class="block font-medium text-stone-900">{{ $ticket->user->name }}</span>
                        <span class="block text-xs text-stone-500">{{ $ticket->user->role->label() }}</span>
                    </td>
                @endif
                <td><x-badge :status="$ticket->type" /></td>
                <td><x-badge :status="$ticket->status" /></td>
                <td><x-date :value="$ticket->updated_at" /></td>
                <td><x-button :href="route($portal->route('tickets.show'), $ticket)" variant="ghost" size="sm" icon="eye">عرض</x-button></td>
            </tr>
        @endforeach
    </x-table>
</x-layouts.portal>
