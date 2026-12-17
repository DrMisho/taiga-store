@props(['title', 'heading', 'subheading' => null, 'portal' => null])

@php($appName = app(\App\Support\Settings::class)->marketplaceName())

{{-- Sign-in, registration, password reset and error pages. --}}
<x-layouts.base :title="$title.' · '.$appName" class="flex min-h-screen flex-col">
    <header class="sticky top-0 z-20 border-b border-stone-200 bg-white/90 px-4 py-2.5 backdrop-blur sm:px-6 lg:px-10">
        <div class="mx-auto flex w-full max-w-7xl items-center">
            <x-launch-countdown />
        </div>
    </header>

    <div class="grid flex-1 lg:grid-cols-[1fr_1.1fr]">
        <div class="flex flex-col justify-center px-6 py-12 sm:px-12 lg:px-20">
            <div class="mx-auto w-full max-w-md">
                <div class="mb-10 flex items-center gap-3">
                    <x-logo class="h-11" :label="$appName" />
                    @if ($portal)
                        <span class="border-s border-stone-200 ps-3 text-xs font-medium text-brand-700">{{ $portal->label() }}</span>
                    @endif
                </div>

                <h1 class="text-2xl font-bold tracking-tight text-stone-900">{{ $heading }}</h1>
                @if ($subheading)
                    <p class="mt-2 text-sm leading-relaxed text-stone-500">{{ $subheading }}</p>
                @endif

                <div class="mt-8 space-y-5">
                    <x-flash />
                    {{ $slot }}
                </div>
            </div>
        </div>

        <div class="relative hidden overflow-hidden bg-brand-950 lg:block" aria-hidden="true">
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top_left,var(--color-brand-600),transparent_55%),radial-gradient(ellipse_at_bottom_right,var(--color-brand-800),transparent_60%)] opacity-70"></div>
            <svg class="absolute inset-x-0 bottom-0 w-full text-brand-900/80" viewBox="0 0 800 300" fill="currentColor" preserveAspectRatio="xMidYMax slice">
                <path d="M0 300V210l40-70 40 70 30-52 34 60 44-96 46 96 30-50 36 62 48-110 50 110 28-46 34 56 44-88 44 88 32-56 36 62 46-100 48 100 30-48 20 32v70z"/>
            </svg>
            <div class="relative flex h-full flex-col justify-center px-16 text-white">
                <p class="text-4xl leading-snug font-bold">سوقٌ واحد،<br>ومتاجر كثيرة.</p>
                <p class="mt-5 max-w-md text-base leading-relaxed text-brand-200">
                    منصة {{ $appName }} تجمع المتاجر والمشترين في مكان واحد: كل متجر يدير منتجاته وطلباته باستقلال تام.
                </p>
            </div>
        </div>
    </div>
</x-layouts.base>
