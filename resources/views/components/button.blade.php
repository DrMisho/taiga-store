@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'icon' => null, 'type' => 'submit'])

@php
    $classes = implode(' ', [
        'inline-flex cursor-pointer items-center justify-center gap-2 rounded-lg font-semibold whitespace-nowrap transition',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600',
        'disabled:pointer-events-none disabled:opacity-50',
        match ($size) {
            'sm' => 'px-3 py-1.5 text-xs',
            default => 'px-4 py-2.5 text-sm',
        },
        match ($variant) {
            'secondary' => 'border border-stone-300 bg-white text-stone-700 shadow-xs hover:bg-stone-50',
            'danger' => 'bg-red-600 text-white shadow-xs hover:bg-red-700',
            'danger-outline' => 'border border-red-200 bg-white text-red-700 hover:bg-red-50',
            'ghost' => 'text-stone-600 hover:bg-stone-100 hover:text-stone-900',
            default => 'bg-brand-600 text-white shadow-xs shadow-brand-600/20 hover:bg-brand-700',
        },
    ]);
@endphp

{{-- One button for links and form submits, so both always look identical. --}}
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon) <x-icon :name="$icon" class="size-4" /> @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon) <x-icon :name="$icon" class="size-4" /> @endif
        {{ $slot }}
    </button>
@endif
