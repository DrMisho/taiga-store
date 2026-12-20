<x-layouts.storefront title="تذاكر الدعم">
    <div class="space-y-6">
        <div>
            <a href="{{ route('storefront.account.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#5A6678] hover:text-[#0F2744]">
                <x-icon name="arrow-back" class="size-3.5" /> العودة إلى حسابي
            </a>
            <h1 class="mt-2 text-xl font-extrabold text-[#0F1B2D]">الدعم الفني والشكاوى</h1>
            <p class="mt-0.5 text-xs text-[#5A6678]">تواصل مباشرة مع إدارة المنصة لأي استفسار أو شكوى حول طلباتك.</p>
        </div>

        <div class="grid gap-6 lg:grid-cols-[1fr_24rem] lg:items-start">
            {{-- Tickets List --}}
            <div class="space-y-3">
                @if ($tickets->isEmpty())
                    <div class="rounded-2xl border border-[#E1E5EC] bg-white p-10 text-center">
                        <x-icon name="message" class="mx-auto size-9 text-[#929CAB]" />
                        <p class="mt-3 text-sm font-bold text-[#0F1B2D]">لا توجد تذاكر دعم بعد</p>
                    </div>
                @else
                    @foreach ($tickets as $ticket)
                        <a href="{{ route('storefront.account.tickets.show', $ticket->id) }}"
                           class="block rounded-2xl border border-[#E1E5EC] bg-white p-5 transition hover:border-[#C7CEDA]">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2 text-xs text-[#5A6678]">
                                        <span class="font-bold text-[#0F2744]">{{ $ticket->type->label() }}</span>
                                        <span aria-hidden="true">·</span>
                                        <span class="{{ $ticket->isOpen() ? 'font-semibold text-[#15803D]' : 'text-[#929CAB]' }}">{{ $ticket->status->label() }}</span>
                                        @if ($ticket->storeOrder)
                                            <span aria-hidden="true">·</span>
                                            <span class="ltr-text font-mono">{{ $ticket->storeOrder->displayCode() }}</span>
                                        @endif
                                    </div>
                                    <h2 class="text-sm font-extrabold text-[#0F1B2D]">{{ $ticket->subject }}</h2>
                                </div>
                                <span class="text-xs text-[#929CAB]"><x-date :value="$ticket->updated_at" /></span>
                            </div>
                        </a>
                    @endforeach

                    <div class="pt-2">{{ $tickets->links() }}</div>
                @endif
            </div>

            {{-- Open New Ticket Form --}}
            <aside class="rounded-2xl border border-[#E1E5EC] bg-white p-5">
                <h2 class="text-base font-extrabold text-[#0F1B2D]">فتح تذكرة جديدة</h2>
                <form method="POST" action="{{ route('storefront.account.tickets.store') }}" class="mt-4 space-y-4">
                    @csrf
                    <x-form.select name="type" label="النوع" :options="\App\Enums\TicketType::options()" required />
                    <x-form.field name="store_order_id" label="ربط بطلب (اختياري)">
                        <select name="store_order_id" id="store_order_id" class="field-control">
                            <option value="">بدون ربط بطلب</option>
                            @foreach ($orders as $ord)
                                <option value="{{ $ord->id }}" @selected((string) old('store_order_id') === (string) $ord->id)>
                                    {{ $ord->displayCode() }} — {{ $ord->store?->name }}
                                </option>
                            @endforeach
                        </select>
                    </x-form.field>
                    <x-form.input name="subject" label="الموضوع" required minlength="3" maxlength="150" />
                    <x-form.textarea name="body" label="التفاصيل" required rows="4" minlength="5" maxlength="4000" />
                    <button type="submit" class="h-11 w-full cursor-pointer rounded-xl bg-[#0F2744] text-sm font-bold text-white hover:bg-[#081A30]">إرسال التذكرة</button>
                </form>
            </aside>
        </div>
    </div>
</x-layouts.storefront>
