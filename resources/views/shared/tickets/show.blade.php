@php
    $isAdmin = $portal === \App\Enums\Portal::Admin;
    $viewer = auth()->user();
@endphp

<x-layouts.portal :title="$ticket->subject" :subtitle="'تذكرة رقم #'.$ticket->id" :back="route($portal->route('tickets.index'))">
    <x-slot:actions>
        <x-badge :status="$ticket->type" />
        <x-badge :status="$ticket->status" />
        @if ($isAdmin)
            <x-action :action="route('admin.tickets.status', $ticket)" method="PUT"
                      :fields="['status' => $ticket->isOpen() ? \App\Enums\TicketStatus::Closed->value : \App\Enums\TicketStatus::Open->value]"
                      :icon="$ticket->isOpen() ? 'check-circle' : 'refresh'">
                {{ $ticket->isOpen() ? 'إغلاق التذكرة' : 'إعادة فتح' }}
            </x-action>
        @endif
    </x-slot:actions>

    <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
        <div class="space-y-4">
            {{-- The opening message followed by the thread, oldest first. --}}
            @foreach ([['sender' => $ticket->user, 'body' => $ticket->body, 'at' => $ticket->created_at], ...$ticket->messages->map(fn ($message) => ['sender' => $message->sender, 'body' => $message->body, 'at' => $message->created_at])] as $entry)
                @php($mine = $entry['sender']->is($viewer))
                <article @class(['rounded-2xl border p-5 shadow-card', 'border-brand-200 bg-brand-50/60 ms-6 sm:ms-12' => $mine, 'border-stone-200 bg-white me-6 sm:me-12' => ! $mine])>
                    <header class="flex flex-wrap items-center justify-between gap-2 text-xs text-stone-500">
                        <span class="flex items-center gap-2">
                            <span class="text-sm font-semibold text-stone-900">{{ $mine ? 'أنت' : $entry['sender']->name }}</span>
                            @if ($entry['sender']->isAdmin())
                                <x-badge tone="info">الإدارة</x-badge>
                            @endif
                        </span>
                        <x-date :value="$entry['at']" />
                    </header>
                    <p class="mt-3 text-sm leading-relaxed whitespace-pre-line text-stone-700">{{ $entry['body'] }}</p>
                </article>
            @endforeach

            @if ($ticket->isOpen())
                <x-card title="إضافة رد">
                    <form method="POST" action="{{ route($portal->route('tickets.reply'), $ticket) }}" class="space-y-4">
                        @csrf
                        <x-form.textarea name="body" rows="4" required maxlength="5000" aria-label="نص الرد" />
                        <x-button icon="message">إرسال الرد</x-button>
                    </form>
                </x-card>
            @else
                <x-alert>هذه التذكرة مغلقة ولا تقبل ردودًا جديدة.</x-alert>
            @endif
        </div>

        <x-card title="تفاصيل التذكرة" class="self-start">
            <dl class="divide-y divide-stone-100">
                @if ($isAdmin)
                    <x-detail label="المرسِل">
                        <a href="{{ route('admin.users.show', $ticket->user_id) }}" class="text-brand-700 hover:underline">{{ $ticket->user->name }}</a>
                        <span class="text-xs text-stone-500">({{ $ticket->user->role->label() }})</span>
                    </x-detail>
                    <x-detail label="الهاتف" ltr>{{ $ticket->user->phone }}</x-detail>
                    <x-detail label="البريد" ltr>{{ $ticket->user->email }}</x-detail>
                @endif
                <x-detail label="الطلب المرتبط">
                    @if ($ticket->storeOrder)
                        @if ($isAdmin || $ticket->storeOrder->store_id === $viewer->store?->id)
                            <a href="{{ route($portal->route('orders.show'), $ticket->storeOrder) }}" class="ltr-text text-brand-700 hover:underline">{{ $ticket->storeOrder->code }}</a>
                        @else
                            <span class="ltr-text">{{ $ticket->storeOrder->code }}</span>
                        @endif
                    @endif
                </x-detail>
                <x-detail label="تاريخ الفتح"><x-date :value="$ticket->created_at" /></x-detail>
                <x-detail label="آخر تحديث"><x-date :value="$ticket->updated_at" /></x-detail>
            </dl>
        </x-card>
    </div>
</x-layouts.portal>
