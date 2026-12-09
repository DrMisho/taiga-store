@props(['label', 'value', 'icon', 'tone' => 'brand', 'hint' => null, 'href' => null])

@php
    $iconClasses = match ($tone) {
        'warning' => 'bg-amber-100 text-amber-700',
        'danger' => 'bg-red-100 text-red-700',
        'info' => 'bg-sky-100 text-sky-700',
        'neutral' => 'bg-stone-100 text-stone-600',
        default => 'bg-brand-100 text-brand-700',
    };
    $tag = $href ? 'a' : 'div';
@endphp

{{-- The value sits on its own row so long amounts are never cut off. --}}
<{{ $tag }} @if ($href) href="{{ $href }}" @endif
    {{ $attributes->class(['block rounded-2xl border border-stone-200 bg-white p-5 shadow-card transition', 'hover:border-brand-300 hover:shadow-md' => $href]) }}>
    <span class="flex items-center gap-3">
        <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $iconClasses }}">
            <x-icon :name="$icon" />
        </span>
        <span class="text-xs font-medium text-stone-500">{{ $label }}</span>
    </span>
    <span class="mt-3 block text-2xl font-bold tracking-tight text-stone-900">{{ $value }}</span>
    @if ($hint)
        <span class="mt-1 block text-xs text-stone-400">{{ $hint }}</span>
    @endif
</{{ $tag }}>
