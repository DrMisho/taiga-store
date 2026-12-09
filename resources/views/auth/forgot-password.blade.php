<x-layouts.guest title="استعادة كلمة المرور" heading="نسيت كلمة المرور؟" :portal="$portal"
                 subheading="أدخل بريدك الإلكتروني وسنرسل إليك رابطًا لتعيين كلمة مرور جديدة.">
    <form method="POST" action="{{ route($portal->route('password.email')) }}" class="space-y-5">
        @csrf

        <x-form.input name="email" type="email" label="البريد الإلكتروني" required autofocus autocomplete="username" />

        <x-button class="w-full">إرسال رابط الاستعادة</x-button>
    </form>

    <p class="text-center text-sm">
        <a href="{{ route($portal->route('login')) }}" class="font-semibold text-brand-700 hover:text-brand-800">العودة إلى تسجيل الدخول</a>
    </p>
</x-layouts.guest>
