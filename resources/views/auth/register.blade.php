@php
    $registerSubheading = \App\Services\SubscriptionService::isEnabled()
        ? 'أنشئ حسابك أولًا، ثم قدّم طلب فتح المتجر. يُفعَّل المتجر بعد موافقة الإدارة وتأكيد استلام الاشتراك الأول نقدًا.'
        : 'أنشئ حسابك أولًا، ثم قدّم طلب فتح المتجر. يُفعَّل المتجر فور موافقة الإدارة.';
@endphp

<x-layouts.guest title="حساب تاجر جديد" heading="إنشاء حساب تاجر" :portal="$portal"
                 :subheading="$registerSubheading">
    <form method="POST" action="{{ route('merchant.register.store') }}" class="space-y-5">
        @csrf

        <x-form.input name="name" label="الاسم الكامل" required autofocus autocomplete="name" maxlength="120" />
        <x-form.input name="email" type="email" label="البريد الإلكتروني" required autocomplete="username" />
        <x-form.input name="phone" type="tel" label="رقم الهاتف" required autocomplete="tel" hint="أرقام فقط، ويمكن أن يبدأ بعلامة +." />
        <x-form.input name="password" type="password" label="كلمة المرور" required autocomplete="new-password" hint="8 أحرف على الأقل، وتتضمن حرفًا ورقمًا." />
        <x-form.input name="password_confirmation" type="password" label="تأكيد كلمة المرور" required autocomplete="new-password" />

        <x-button class="w-full">إنشاء الحساب</x-button>
    </form>

    <p class="text-center text-sm text-stone-500">
        لديك حساب؟
        <a href="{{ route('merchant.login') }}" class="font-semibold text-brand-700 hover:text-brand-800">تسجيل الدخول</a>
    </p>
</x-layouts.guest>
