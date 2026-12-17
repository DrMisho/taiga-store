<x-layouts.portal title="إعدادات المنصة" subtitle="إعدادات عامة يقرؤها تطبيق المشترين ولوحة التجار.">
    <div class="grid gap-6 lg:grid-cols-2">
        <x-card title="الدعم" description="الرقم الذي يظهر للمشترين والتجار للتواصل مع إدارة المنصة.">
            <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-5">
                @csrf
                @method('PUT')
                <x-form.input name="platform_support_phone" type="tel" label="رقم هاتف الدعم" :value="$supportPhone" required
                              hint="أرقام فقط، ويمكن أن يبدأ بعلامة +." />
                <x-button>حفظ</x-button>
            </form>
        </x-card>

        <x-card title="ثوابت المنصة" description="تُضبط من إعدادات الخادم وليست قابلة للتعديل من اللوحة.">
            <dl class="divide-y divide-stone-100">
                <x-detail label="اسم المنصة">{{ $marketplaceName }}</x-detail>
                <x-detail label="العملة" ltr>{{ $currency }}</x-detail>
                <x-detail label="سعر صرف الدولار" ltr>1 USD = {{ \App\Support\Money::format($usdToSypRate, $currency) }}</x-detail>
                <x-detail label="المنطقة الزمنية للعرض" ltr>{{ config('marketplace.display_timezone') }}</x-detail>
                <x-detail label="حد البانرات الفعّالة لكل متجر">{{ config('marketplace.limits.active_banners_per_store') }}</x-detail>
            </dl>
        </x-card>
    </div>
</x-layouts.portal>
