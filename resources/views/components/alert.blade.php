@props(['tone' => 'info', 'title' => null])

@php
    [$classes, $icon] = match ($tone) {
        'success' => ['border-emerald-200 bg-emerald-50 text-emerald-900', 'check-circle'],
        'warning' => ['border-amber-200 bg-amber-50 text-amber-900', 'alert-triangle'],
        'danger' => ['border-red-200 bg-red-50 text-red-900', 'x-circle'],
        default => ['border-sky-200 bg-sky-50 text-sky-900', 'info'],
    };
@endphp

<div {{ $attributes->merge(['class' => "flex gap-3 rounded-xl border px-4 py-3.5 text-sm {$classes}", 'role' => $tone === 'danger' ? 'alert' : 'status']) }}>
    <x-icon :name="$icon" class="mt-0.5" />
    <div class="min-w-0 flex-1 leading-relaxed">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        {{ $slot }}
    </div>
    @isset($action)
        <div class="shrink-0 self-center">{{ $action }}</div>
    @endisset
</div>
