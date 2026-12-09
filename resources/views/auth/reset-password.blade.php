<x-layouts.guest title="كلمة مرور جديدة" heading="تعيين كلمة مرور جديدة" :portal="$portal"
                 subheading="بعد الحفظ ستُسجَّل خارج جميع الأجهزة، وتدخل بكلمة المرور الجديدة.">
    <form method="POST" action="{{ route($portal->route('password.update')) }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <x-form.input name="email" type="email" label="البريد الإلكتروني" :value="$email" required autocomplete="username" />
        <x-form.input name="password" type="password" label="كلمة المرور الجديدة" required autofocus autocomplete="new-password" hint="8 أحرف على الأقل، وتتضمن حرفًا ورقمًا." />
        <x-form.input name="password_confirmation" type="password" label="تأكيد كلمة المرور" required autocomplete="new-password" />

        <x-button class="w-full">حفظ كلمة المرور</x-button>
    </form>
</x-layouts.guest>
