<x-layouts.storefront title="حسابي">
    <div class="space-y-6">
        {{-- Profile Hero Card --}}
        <section class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-[#0F2744] p-6 text-white">
            <div class="flex items-center gap-4">
                <div class="grid size-14 shrink-0 place-items-center rounded-full bg-[#3DB582] text-xl font-extrabold text-white">
                    {{ mb_substr($buyer->name, 0, 1) }}
                </div>
                <div>
                    <h1 class="text-xl font-extrabold">{{ $buyer->name }}</h1>
                    <p class="ltr-text mt-0.5 text-start text-xs text-white/75">{{ $buyer->email }} · {{ $buyer->phone }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('storefront.logout') }}">
                @csrf
                <button type="submit" class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-white/15 bg-white/10 px-4 py-2 text-xs font-bold text-white transition hover:bg-white/20">
                    <x-icon name="log-out" class="size-4" />
                    <span>تسجيل الخروج</span>
                </button>
            </form>
        </section>

        {{-- Quick Links Row --}}
        <div class="grid gap-4 sm:grid-cols-3">
            <a href="{{ route('storefront.orders.index') }}" class="flex items-center justify-between rounded-2xl border border-[#E1E5EC] bg-white p-5 transition hover:border-[#C7CEDA]">
                <div>
                    <p class="text-xs font-semibold text-[#5A6678]">طلباتي</p>
                    <p class="mt-1 text-2xl font-extrabold text-[#0F2744] tabular-nums">{{ $ordersCount }}</p>
                </div>
                <x-icon name="shopping-bag" class="size-6 text-[#3DB582]" />
            </a>

            <a href="{{ route('storefront.favorites.index') }}" class="flex items-center justify-between rounded-2xl border border-[#E1E5EC] bg-white p-5 transition hover:border-[#C7CEDA]">
                <div>
                    <p class="text-xs font-semibold text-[#5A6678]">المفضلة</p>
                    <p class="mt-1 text-2xl font-extrabold text-[#0F2744] tabular-nums">{{ $favoritesCount }}</p>
                </div>
                <x-icon name="heart" class="size-6 text-[#D14343]" />
            </a>

            <a href="{{ route('storefront.account.tickets') }}" class="flex items-center justify-between rounded-2xl border border-[#E1E5EC] bg-white p-5 transition hover:border-[#C7CEDA]">
                <div>
                    <p class="text-xs font-semibold text-[#5A6678]">تذاكر الدعم</p>
                    <p class="mt-1 text-2xl font-extrabold text-[#0F2744] tabular-nums">{{ $ticketsCount }}</p>
                </div>
                <x-icon name="message" class="size-6 text-[#0F2744]" />
            </a>
        </div>

        {{-- Edit Profile & Password Forms --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-2xl border border-[#E1E5EC] bg-white p-6">
                <h2 class="text-base font-extrabold text-[#0F1B2D]">البيانات الشخصية</h2>
                <form method="POST" action="{{ route('storefront.account.profile') }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')
                    <x-form.input name="name" label="الاسم الكامل" :value="$buyer->name" required />
                    <x-form.input name="email" type="email" label="البريد الإلكتروني" :value="$buyer->email" required ltr />
                    <x-form.input name="phone" label="رقم الهاتف" :value="$buyer->phone" required ltr />
                    <button type="submit" class="h-10 cursor-pointer rounded-xl bg-[#0F2744] px-5 text-sm font-bold text-white hover:bg-[#081A30]">حفظ التغييرات</button>
                </form>
            </section>

            <section class="rounded-2xl border border-[#E1E5EC] bg-white p-6">
                <h2 class="text-base font-extrabold text-[#0F1B2D]">تغيير كلمة المرور</h2>
                <form method="POST" action="{{ route('storefront.account.password') }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')
                    <x-form.input name="current_password" type="password" label="كلمة المرور الحالية" required ltr />
                    <x-form.input name="password" type="password" label="كلمة المرور الجديدة" required ltr hint="8 أحرف على الأقل." />
                    <x-form.input name="password_confirmation" type="password" label="تأكيد كلمة المرور الجديدة" required ltr />
                    <button type="submit" class="h-10 cursor-pointer rounded-xl bg-[#0F2744] px-5 text-sm font-bold text-white hover:bg-[#081A30]">تحديث كلمة المرور</button>
                </form>
            </section>
        </div>
    </div>
</x-layouts.storefront>
