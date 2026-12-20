<x-layouts.storefront title="إنشاء حساب جديد">
    <div class="mx-auto max-w-md py-6">
        <div class="rounded-2xl border border-[#E1E5EC] bg-white p-6 sm:p-8">
            <div class="mb-6 space-y-1.5 text-center">
                <h1 class="text-xl font-extrabold text-[#0F1B2D]">إنشاء حساب مشتري</h1>
                <p class="text-xs text-[#5A6678]">أنشئ حسابك مجانًا وابدأ التسوّق من جميع المتاجر.</p>
            </div>

            <form method="POST" action="{{ route('storefront.register.store') }}" class="space-y-4">
                @csrf
                <x-form.input name="name" label="الاسم الكامل" required autofocus autocomplete="name" />
                <x-form.input name="email" type="email" label="البريد الإلكتروني" required ltr autocomplete="email" />
                <x-form.input name="phone" label="رقم الهاتف" required ltr autocomplete="tel" placeholder="09XXXXXXXX" />
                <x-form.input name="password" type="password" label="كلمة المرور" required ltr autocomplete="new-password" hint="8 أحرف على الأقل." />
                <x-form.input name="password_confirmation" type="password" label="تأكيد كلمة المرور" required ltr autocomplete="new-password" />

                <button type="submit" class="h-11 w-full cursor-pointer rounded-xl bg-[#0F2744] text-sm font-bold text-white transition hover:bg-[#081A30]">
                    إنشاء الحساب
                </button>
            </form>

            <div class="mt-6 border-t border-[#E1E5EC] pt-5 text-center text-xs text-[#5A6678]">
                لديك حساب بالفعل؟
                <a href="{{ route('storefront.login') }}" class="font-bold text-[#3DB582] hover:text-[#0F2744]">سجّل الدخول</a>
            </div>
        </div>
    </div>
</x-layouts.storefront>
