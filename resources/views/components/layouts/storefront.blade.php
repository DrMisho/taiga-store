@props(['title' => null, 'description' => null])

@php
    $appName = app(\App\Support\Settings::class)->marketplaceName();
    $supportPhone = app(\App\Support\Settings::class)->supportPhone();
    $pageTitle = $title ? "{$title} · {$appName}" : $appName;
    $user = auth()->user();
    $isBuyer = $user?->isBuyer() ?? false;
    $cartCount = $isBuyer ? (int) $user->cartItems()->sum('quantity') : 0;
    $favoritesCount = $isBuyer ? (int) $user->favoriteProducts()->count() : 0;
@endphp

<x-layouts.base :title="$pageTitle" class="min-h-full bg-[#F4F6F9] font-sans text-[#0F1B2D] antialiased pb-16 md:pb-0">
    {{-- Launch countdown bar (non-sticky so mobile sticky height stays compact). --}}
    <div class="border-b border-[#E1E5EC] bg-white">
        <div class="mx-auto max-w-7xl px-4 py-2 sm:px-6 lg:px-8">
            <x-launch-countdown />
        </div>
    </div>

    {{-- Top Navigation Bar: strict 3-zone layout (Brand — Nav Links — Actions). --}}
    <header class="sticky top-0 z-30 border-b border-[#E1E5EC] bg-white/95 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-8 px-4 sm:px-6 lg:px-8">
            {{-- Zone 1: Brand wordmark --}}
            <a href="{{ route('storefront.home') }}" class="flex shrink-0 items-center whitespace-nowrap" aria-label="{{ $appName }}">
                <x-logo class="h-7 sm:h-8" :label="$appName" />
            </a>

            {{-- Zone 2: Primary navigation links --}}
            <nav class="hidden items-center gap-6 text-sm font-semibold text-[#5A6678] md:flex" aria-label="التنقل الرئيسي">
                <a href="{{ route('storefront.home') }}" @class(['whitespace-nowrap shrink-0 transition-colors hover:text-[#0F2744]', 'text-[#0F2744] underline decoration-[#3DB582] decoration-2 underline-offset-8' => request()->routeIs('storefront.home')])>الرئيسية</a>
                <a href="{{ route('storefront.products.index') }}" @class(['whitespace-nowrap shrink-0 transition-colors hover:text-[#0F2744]', 'text-[#0F2744] underline decoration-[#3DB582] decoration-2 underline-offset-8' => request()->routeIs('storefront.products.*')])>التسوق</a>
                <a href="{{ route('storefront.stores.index') }}" @class(['whitespace-nowrap shrink-0 transition-colors hover:text-[#0F2744]', 'text-[#0F2744] underline decoration-[#3DB582] decoration-2 underline-offset-8' => request()->routeIs('storefront.stores.*')])>المتاجر</a>
                @if ($isBuyer)
                    <a href="{{ route('storefront.favorites.index') }}" @class(['whitespace-nowrap shrink-0 transition-colors hover:text-[#0F2744]', 'text-[#0F2744] underline decoration-[#3DB582] decoration-2 underline-offset-8' => request()->routeIs('storefront.favorites.*')])>
                        المفضلة
                        @if ($favoritesCount > 0)
                            <span class="ms-1 text-xs font-bold text-[#3DB582] tabular-nums">({{ $favoritesCount }})</span>
                        @endif
                    </a>
                    <a href="{{ route('storefront.orders.index') }}" @class(['whitespace-nowrap shrink-0 transition-colors hover:text-[#0F2744]', 'text-[#0F2744] underline decoration-[#3DB582] decoration-2 underline-offset-8' => request()->routeIs('storefront.orders.*')])>طلباتي</a>
                @endif
            </nav>

            {{-- Zone 3: Primary action cluster --}}
            <div class="flex shrink-0 items-center gap-2.5">
                <a href="{{ route('storefront.cart.index') }}"
                   class="relative inline-flex h-10 items-center gap-2 rounded-xl border border-[#E1E5EC] bg-[#F4F6F9] px-3 text-sm font-semibold text-[#0F2744] transition hover:border-[#C7CEDA] hover:bg-white whitespace-nowrap shrink-0"
                   aria-label="سلة التسوق">
                    <x-icon name="shopping-cart" class="size-4.5" />
                    <span class="hidden sm:inline">السلة</span>
                    @if ($cartCount > 0)
                        <span class="inline-flex min-w-5 items-center justify-center rounded-md bg-[#3DB582] px-1.5 py-0.5 text-[11px] font-extrabold text-white tabular-nums">{{ $cartCount }}</span>
                    @endif
                </a>

                @if ($isBuyer)
                    <a href="{{ route('storefront.account.index') }}"
                       class="inline-flex h-10 items-center gap-2 rounded-xl bg-[#0F2744] px-4 text-sm font-semibold text-white transition hover:bg-[#081A30] whitespace-nowrap shrink-0">
                        <x-icon name="user" class="size-4" />
                        <span class="max-w-28 truncate">{{ $user->name }}</span>
                    </a>
                @elseif ($user)
                    @php($portal = \App\Enums\Portal::forRole($user->role))
                    @if ($portal)
                        <a href="{{ route($portal->route('dashboard')) }}"
                           class="inline-flex h-10 items-center gap-2 rounded-xl bg-[#0F2744] px-4 text-sm font-semibold text-white transition hover:bg-[#081A30] whitespace-nowrap shrink-0">
                            <span>{{ $portal->label() }}</span>
                        </a>
                    @endif
                @else
                    <a href="{{ route('storefront.login') }}"
                       class="inline-flex h-10 items-center gap-2 rounded-xl bg-[#0F2744] px-4 text-sm font-semibold text-white transition hover:bg-[#081A30] whitespace-nowrap shrink-0">
                        <span>تسجيل الدخول</span>
                    </a>
                @endif
            </div>
        </div>
    </header>

    {{-- Main Page Content --}}
    <main class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        <div class="mb-5">
            <x-flash />
        </div>

        {{ $slot }}
    </main>

    {{-- Clean Storefront Footer --}}
    <footer class="mt-14 border-t border-[#E1E5EC] bg-white">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="grid gap-8 md:grid-cols-3">
                <div class="space-y-3">
                    <x-logo class="h-7" :label="$appName" />
                    <p class="max-w-sm text-sm leading-relaxed text-[#5A6678]">
                        منصة تسوّق تجمع المتاجر السورية في مكان واحد مع الدفع عند الاستلام وطلبات مستقلة لكل متجر.
                    </p>
                </div>

                <div class="space-y-2.5 text-sm">
                    <p class="font-bold text-[#0F1B2D]">تصفّح المتجر</p>
                    <ul class="space-y-2 text-[#5A6678]">
                        <li><a href="{{ route('storefront.home') }}" class="transition hover:text-[#0F2744]">الرئيسية</a></li>
                        <li><a href="{{ route('storefront.products.index') }}" class="transition hover:text-[#0F2744]">جميع المنتجات</a></li>
                        <li><a href="{{ route('storefront.stores.index') }}" class="transition hover:text-[#0F2744]">المتاجر المعتمدة</a></li>
                    </ul>
                </div>

                <div class="space-y-2.5 text-sm">
                    <p class="font-bold text-[#0F1B2D]">بوابات المنصة</p>
                    <ul class="space-y-2 text-[#5A6678]">
                        <li><a href="{{ route('merchant.register') }}" class="transition hover:text-[#0F2744]">افتح متجرك معنا</a></li>
                        <li><a href="{{ route('merchant.login') }}" class="transition hover:text-[#0F2744]">بوابة التجار</a></li>
                        <li><a href="{{ route('admin.login') }}" class="transition hover:text-[#0F2744]">بوابة الإدارة</a></li>
                        @if ($supportPhone)
                            <li class="pt-1 text-xs text-[#929CAB]">الدعم: <span class="ltr-text font-semibold text-[#5A6678]">{{ $supportPhone }}</span></li>
                        @endif
                    </ul>
                </div>
            </div>

            <div class="mt-8 flex flex-wrap items-center justify-between gap-4 border-t border-[#E1E5EC] pt-6 text-xs text-[#929CAB]">
                <p>© {{ date('Y') }} {{ $appName }}. جميع الحقوق محفوظة.</p>
                <p>الدفع نقدًا عند الاستلام · جميع الأسعار بالليرة السورية (ل.س)</p>
            </div>
        </div>
    </footer>

    {{-- Mobile Bottom Navigation Bar (compact <= 58px height) --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-[#E1E5EC] bg-white/95 backdrop-blur md:hidden" aria-label="شريط التنقل السفلي">
        <div class="grid h-14 grid-cols-4">
            <a href="{{ route('storefront.home') }}" @class(['flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold', 'text-[#0F2744]' => request()->routeIs('storefront.home'), 'text-[#929CAB]' => ! request()->routeIs('storefront.home')])>
                <x-icon name="home" class="size-5" />
                <span>الرئيسية</span>
            </a>
            <a href="{{ route('storefront.products.index') }}" @class(['flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold', 'text-[#0F2744]' => request()->routeIs('storefront.products.*'), 'text-[#929CAB]' => ! request()->routeIs('storefront.products.*')])>
                <x-icon name="grid" class="size-5" />
                <span>التسوق</span>
            </a>
            <a href="{{ route('storefront.cart.index') }}" @class(['relative flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold', 'text-[#0F2744]' => request()->routeIs('storefront.cart.*'), 'text-[#929CAB]' => ! request()->routeIs('storefront.cart.*')])>
                <x-icon name="shopping-cart" class="size-5" />
                <span>السلة @if ($cartCount > 0) ({{ $cartCount }}) @endif</span>
            </a>
            <a href="{{ $isBuyer ? route('storefront.account.index') : route('storefront.login') }}" @class(['flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold', 'text-[#0F2744]' => request()->routeIs('storefront.account.*', 'storefront.login'), 'text-[#929CAB]' => ! request()->routeIs('storefront.account.*', 'storefront.login')])>
                <x-icon name="user" class="size-5" />
                <span>{{ $isBuyer ? 'حسابي' : 'دخول' }}</span>
            </a>
        </div>
    </nav>
</x-layouts.base>
