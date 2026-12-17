<x-layouts.base :title="$title.' · '.$portal->label().' · '.$appName">
    {{-- The mobile menu is a checkbox: opening and closing it needs no JavaScript. --}}
    <input type="checkbox" id="nav-toggle" class="peer sr-only" aria-hidden="true" tabindex="-1">
    <label for="nav-toggle" class="fixed inset-0 z-30 hidden bg-stone-950/50 backdrop-blur-xs peer-checked:block lg:hidden" aria-hidden="true"></label>

    <aside class="fixed inset-y-0 start-0 z-40 flex w-72 translate-x-full flex-col bg-brand-950 text-brand-100 transition-transform duration-200 peer-checked:translate-x-0 lg:translate-x-0">
        <a href="{{ route($portal->route('dashboard')) }}" class="flex items-center gap-3 px-6 py-5">
            <x-logo light class="h-9" :label="$appName" />
            <span class="border-s border-brand-800 ps-3 text-xs font-medium text-brand-300">{{ $portal->label() }}</span>
        </a>

        <nav class="flex-1 space-y-6 overflow-y-auto px-4 py-4" aria-label="القائمة الرئيسية">
            @foreach ($navigation as $group)
                <div>
                    @if ($group['label'])
                        <p class="mb-2 px-3 text-[11px] font-semibold tracking-wide text-brand-400/80">{{ $group['label'] }}</p>
                    @endif
                    <ul class="space-y-1">
                        @foreach ($group['items'] as $item)
                            <li>
                                <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                                   @class([
                                       'group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition',
                                       'bg-brand-800 text-white shadow-inner' => $item['active'],
                                       'text-brand-200 hover:bg-brand-900 hover:text-white' => ! $item['active'],
                                   ])>
                                    <x-icon :name="$item['icon']" @class(['text-brand-300' => $item['active'], 'text-brand-400 group-hover:text-brand-200' => ! $item['active']]) />
                                    <span class="flex-1">{{ $item['label'] }}</span>
                                    @if ($item['badge'] > 0)
                                        <span class="rounded-full bg-amber-400 px-2 py-0.5 text-[11px] font-bold text-amber-950">{{ $item['badge'] }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        <div class="border-t border-brand-900 p-4">
            <div class="flex items-center gap-3 rounded-xl bg-brand-900/60 p-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-700 text-sm font-bold text-white">{{ mb_substr($user->name, 0, 1) }}</span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-white">{{ $user->name }}</p>
                    <p class="ltr-text truncate text-start text-xs text-brand-300">{{ $user->email }}</p>
                </div>
                <form method="POST" action="{{ route($portal->route('logout')) }}">
                    @csrf
                    <button type="submit" class="grid size-9 cursor-pointer place-items-center rounded-lg text-brand-300 transition hover:bg-brand-800 hover:text-white" title="تسجيل الخروج" aria-label="تسجيل الخروج">
                        <x-icon name="log-out" />
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="lg:ps-72">
        <header class="sticky top-0 z-20 border-b border-stone-200 bg-white/90 px-4 py-2.5 backdrop-blur sm:px-6 lg:px-10">
            <div class="mx-auto flex w-full max-w-7xl flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 lg:hidden">
                    <label for="nav-toggle" class="grid size-10 cursor-pointer place-items-center rounded-lg text-stone-600 hover:bg-stone-100" aria-label="فتح القائمة">
                        <x-icon name="menu" />
                    </label>
                    <span class="text-sm font-bold text-stone-900">{{ $appName }}</span>
                </div>

                <div class="w-full lg:flex-1">
                    <x-launch-countdown />
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-10 lg:py-9">
            <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
                <div class="min-w-0">
                    @if ($back)
                        <a href="{{ $back }}" class="mb-2 inline-flex items-center gap-1.5 text-xs font-medium text-stone-500 hover:text-brand-700">
                            <x-icon name="arrow-back" class="size-3.5" /> رجوع
                        </a>
                    @endif
                    <h1 class="text-2xl font-bold tracking-tight text-stone-900">{{ $title }}</h1>
                    @if ($subtitle)
                        <p class="mt-1.5 text-sm text-stone-500">{{ $subtitle }}</p>
                    @endif
                </div>
                @isset($actions)
                    <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
                @endisset
            </div>

            <div class="space-y-6">
                <x-flash />

                @if ($store)
                    <x-store-notice :store="$store" />
                @endif

                {{ $slot }}
            </div>
        </main>
    </div>
</x-layouts.base>
