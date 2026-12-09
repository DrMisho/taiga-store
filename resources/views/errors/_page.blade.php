{{--
    Shared body of every error page. It depends on nothing but the compiled
    assets, so it still renders when the database is unreachable.
--}}
<x-layouts.base :title="$code.' · '.config('marketplace.name')" class="grid place-items-center px-6 py-16">
    <main class="w-full max-w-md text-center">
        <span class="mx-auto grid size-16 place-items-center rounded-2xl bg-brand-100 text-brand-700">
            <x-icon :name="$icon ?? 'alert-triangle'" class="size-8" />
        </span>
        <p class="ltr-text mt-6 text-sm font-bold tracking-widest text-brand-700">{{ $code }}</p>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-stone-900">{{ $heading }}</h1>
        <p class="mt-3 text-sm leading-relaxed text-stone-500">{{ $message }}</p>
        <div class="mt-8 flex justify-center gap-3">
            <x-button :href="url('/')" icon="home">الصفحة الرئيسية</x-button>
            <x-button :href="url()->previous()" variant="secondary">رجوع</x-button>
        </div>
    </main>
</x-layouts.base>
