@props(['title' => null, 'description' => null, 'flush' => false])

<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-card']) }}>
    @if ($title || isset($actions))
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 px-5 py-4">
            <div>
                @if ($title)
                    <h2 class="text-base font-semibold text-stone-900">{{ $title }}</h2>
                @endif
                @if ($description)
                    <p class="mt-0.5 text-xs text-stone-500">{{ $description }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    {{-- `flush` lets tables run edge to edge. --}}
    <div @class(['p-5' => ! $flush])>{{ $slot }}</div>

    @isset($footer)
        <footer class="border-t border-stone-100 bg-stone-50/60 px-5 py-3.5">{{ $footer }}</footer>
    @endisset
</section>
