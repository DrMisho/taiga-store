@props(['label', 'ltr' => false])

{{-- One label/value pair inside a <dl>. --}}
<div {{ $attributes->merge(['class' => 'flex flex-col gap-1 py-3 sm:flex-row sm:gap-4']) }}>
    <dt class="w-40 shrink-0 text-sm text-stone-500">{{ $label }}</dt>
    <dd @class(['min-w-0 flex-1 text-sm font-medium break-words text-stone-900', 'ltr-text text-start' => $ltr])>{{ $slot->isEmpty() ? '—' : $slot }}</dd>
</div>
