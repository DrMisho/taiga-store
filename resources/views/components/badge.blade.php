@props(['status' => null, 'tone' => 'neutral'])

{{--
    Status pill. Pass any enum implementing Displayable as `status` and the
    label and colour come from the enum, so a status looks the same everywhere.
--}}
@php
    $tone = $status?->tone() ?? $tone;

    $classes = match ($tone) {
        'success' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'warning' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        'danger' => 'bg-red-50 text-red-700 ring-red-600/15',
        'info' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
        default => 'bg-stone-100 text-stone-600 ring-stone-500/15',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap ring-1 ring-inset {$classes}"]) }}>
    <span class="size-1.5 rounded-full bg-current opacity-70"></span>
    {{ $status?->label() ?? $slot }}
</span>
