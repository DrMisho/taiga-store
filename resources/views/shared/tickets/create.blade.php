<x-layouts.portal title="تذكرة جديدة" :back="route('merchant.tickets.index')"
                  subtitle="اشرح المشكلة أو الاستفسار بوضوح ليتمكن فريق الإدارة من مساعدتك بسرعة.">
    <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
        <x-card>
            <form method="POST" action="{{ route('merchant.tickets.store') }}" class="space-y-5">
                @csrf

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-form.select name="type" label="النوع" :options="\App\Enums\TicketType::options()" required />
                    <x-form.input name="order_code" label="رقم الطلب (اختياري)" ltr maxlength="20" placeholder="SO-000123"
                                  hint="إن كانت التذكرة تخص طلبًا محددًا من طلبات متجرك." />
                </div>
                @error('store_order_id')
                    <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror

                <x-form.input name="subject" label="الموضوع" required minlength="3" maxlength="150" />
                <x-form.textarea name="body" label="التفاصيل" required rows="7" minlength="5" maxlength="5000" />

                <x-button icon="message">إرسال التذكرة</x-button>
            </form>
        </x-card>

        <x-card title="تواصل مباشر" class="self-start">
            <p class="text-sm leading-relaxed text-stone-600">للحالات العاجلة يمكنك الاتصال بدعم المنصة:</p>
            <p class="ltr-text mt-3 flex items-center justify-end gap-2 text-lg font-bold text-stone-900">
                {{ $supportPhone ?: '—' }}
                <x-icon name="phone" class="text-brand-600" />
            </p>
        </x-card>
    </div>
</x-layouts.portal>
