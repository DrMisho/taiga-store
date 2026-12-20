<x-layouts.storefront :title="$ticket->subject">
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <a href="{{ route('storefront.account.tickets') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#5A6678] hover:text-[#0F2744]">
                <x-icon name="arrow-back" class="size-3.5" /> العودة إلى التذاكر
            </a>
            <h1 class="mt-2 text-xl font-extrabold text-[#0F1B2D]">{{ $ticket->subject }}</h1>
            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-[#5A6678]">
                <span class="font-bold text-[#0F2744]">{{ $ticket->type->label() }}</span>
                <span aria-hidden="true">·</span>
                <span class="{{ $ticket->isOpen() ? 'font-bold text-[#15803D]' : 'text-[#929CAB]' }}">{{ $ticket->status->label() }}</span>
                @if ($ticket->storeOrder)
                    <span aria-hidden="true">·</span>
                    <a href="{{ route('storefront.orders.show', $ticket->storeOrder->id) }}" class="ltr-text font-mono font-bold text-[#3DB582] hover:underline">
                        {{ $ticket->storeOrder->displayCode() }}
                    </a>
                @endif
            </div>
        </div>

        {{-- Original Ticket Message + Replies --}}
        <div class="space-y-3">
            <div class="rounded-2xl border border-[#E1E5EC] bg-white p-5">
                <div class="flex items-center justify-between text-xs text-[#929CAB]">
                    <span class="font-bold text-[#0F2744]">أنت</span>
                    <x-date :value="$ticket->created_at" />
                </div>
                <p class="mt-2.5 whitespace-pre-line text-sm leading-relaxed text-[#0F1B2D]">{{ $ticket->body }}</p>
            </div>

            @foreach ($ticket->messages as $msg)
                @php($isAdminReply = $msg->sender?->isAdmin() ?? false)
                <div @class(['rounded-2xl border p-5', 'border-[#3DB582]/40 bg-[#E5F4EC]/50' => $isAdminReply, 'border-[#E1E5EC] bg-white' => ! $isAdminReply])>
                    <div class="flex items-center justify-between text-xs text-[#929CAB]">
                        <span class="font-bold {{ $isAdminReply ? 'text-[#0F2744]' : 'text-[#5A6678]' }}">
                            {{ $isAdminReply ? 'إدارة المنصة' : 'أنت' }}
                        </span>
                        <x-date :value="$msg->created_at" />
                    </div>
                    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-[#0F1B2D]">{{ $msg->body }}</p>
                </div>
            @endforeach
        </div>

        @if ($ticket->isOpen())
            <form method="POST" action="{{ route('storefront.account.tickets.reply', $ticket->id) }}"
                  class="space-y-3 rounded-2xl border border-[#E1E5EC] bg-white p-5">
                @csrf
                <x-form.textarea name="body" label="إضافة رد" required rows="3" minlength="2" maxlength="4000" />
                <button type="submit" class="h-10 cursor-pointer rounded-xl bg-[#0F2744] px-5 text-sm font-bold text-white hover:bg-[#081A30]">إرسال الرد</button>
            </form>
        @else
            <div class="rounded-2xl border border-[#E1E5EC] bg-[#ECEFF4] p-4 text-center text-xs font-semibold text-[#5A6678]">
                هذه التذكرة مغلقة ولا يمكن إضافة ردود جديدة إليها.
            </div>
        @endif
    </div>
</x-layouts.storefront>
