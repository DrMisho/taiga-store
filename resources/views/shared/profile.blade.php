<x-layouts.portal title="حسابي" subtitle="بياناتك الشخصية وكلمة المرور.">
    <div class="grid gap-6 lg:grid-cols-2">
        <x-card title="البيانات الشخصية">
            <form method="POST" action="{{ route($portal->route('profile.update')) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <x-form.input name="name" label="الاسم" :value="$user->name" required maxlength="120" autocomplete="name" />
                <x-form.input name="email" type="email" label="البريد الإلكتروني" :value="$user->email" required autocomplete="username" />
                <x-form.input name="phone" type="tel" label="رقم الهاتف" :value="$user->phone" required autocomplete="tel" />

                <x-button>حفظ البيانات</x-button>
            </form>
        </x-card>

        <x-card title="تغيير كلمة المرور" description="سيُسجَّل خروجك من جميع الأجهزة الأخرى.">
            <form method="POST" action="{{ route($portal->route('profile.password')) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <x-form.input name="current_password" type="password" label="كلمة المرور الحالية" required autocomplete="current-password" />
                <x-form.input name="password" type="password" label="كلمة المرور الجديدة" required autocomplete="new-password" hint="8 أحرف على الأقل، وتتضمن حرفًا ورقمًا." />
                <x-form.input name="password_confirmation" type="password" label="تأكيد كلمة المرور الجديدة" required autocomplete="new-password" />

                <x-button>تغيير كلمة المرور</x-button>
            </form>
        </x-card>
    </div>
</x-layouts.portal>
