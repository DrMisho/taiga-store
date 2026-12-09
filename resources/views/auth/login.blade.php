<x-layouts.guest title="تسجيل الدخول" heading="تسجيل الدخول" :portal="$portal"
                 subheading="أدخل بريدك الإلكتروني وكلمة المرور للمتابعة إلى {{ $portal->label() }}.">
    <form method="POST" action="{{ route($portal->route('login.store')) }}" class="space-y-5">
        @csrf

        <x-form.input name="email" type="email" label="البريد الإلكتروني" required autofocus autocomplete="username" />
        <x-form.input name="password" type="password" label="كلمة المرور" required autocomplete="current-password" />

        <div class="flex items-center justify-end">
            <a href="{{ route($portal->route('password.request')) }}" class="text-sm font-medium text-brand-700 hover:text-brand-800">نسيت كلمة المرور؟</a>
        </div>

        <x-button class="w-full">دخول</x-button>
    </form>

    @if ($portal === \App\Enums\Portal::Merchant)
        <p class="text-center text-sm text-stone-500">
            ليس لديك حساب تاجر؟
            <a href="{{ route('merchant.register') }}" class="font-semibold text-brand-700 hover:text-brand-800">أنشئ حسابًا وقدّم طلب فتح متجر</a>
        </p>
    @endif
</x-layouts.guest>
