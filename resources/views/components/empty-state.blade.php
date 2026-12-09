@props(['title', 'icon' => 'inbox'])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center px-6 py-14 text-center']) }}>
    <span class="grid size-14 place-items-center rounded-2xl bg-stone-100 text-stone-400">
        <x-icon :name="$icon" class="size-7" />
    </span>
    <p class="mt-4 text-sm font-semibold text-stone-900">{{ $title }}</p>
    @if ($slot->isNotEmpty())
        <p class="mt-1.5 max-w-sm text-sm leading-relaxed text-stone-500">{{ $slot }}</p>
    @endif
    @isset($action)
        <div class="mt-5">{{ $action }}</div>
    @endisset
</div>
