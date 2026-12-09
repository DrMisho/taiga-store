@props(['name', 'label', 'value' => '1', 'checked' => false, 'hint' => null])

<label class="flex cursor-pointer items-start gap-3 text-sm">
    <input type="checkbox" name="{{ $name }}" value="{{ $value }}" @checked($checked)
           {{ $attributes->class(['mt-0.5 size-4 rounded border-stone-300 text-brand-600 accent-brand-600 focus:ring-brand-500']) }}>
    <span>
        <span class="font-medium text-stone-700">{{ $label }}</span>
        @if ($hint)
            <span class="mt-0.5 block text-xs text-stone-500">{{ $hint }}</span>
        @endif
    </span>
</label>
