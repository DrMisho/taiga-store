@props(['name', 'label' => null, 'hint' => null, 'required' => false])

{{-- Label, control, hint and validation message: the wrapper every form control uses. --}}
@php($errorKey = trim(str_replace(['[', ']'], ['.', ''], $name), '.'))

<div {{ $attributes->merge(['class' => 'space-y-1.5']) }}>
    @if ($label)
        <label for="{{ $errorKey }}" class="block text-sm font-medium text-stone-700">
            {{ $label }}
            @if ($required) <span class="text-red-500" aria-hidden="true">*</span> @endif
        </label>
    @endif

    {{ $slot }}

    @error($errorKey)
        <p class="text-xs font-medium text-red-600" id="{{ $errorKey }}-error">{{ $message }}</p>
    @else
        @if ($hint)
            <p class="text-xs leading-relaxed text-stone-500">{{ $hint }}</p>
        @endif
    @enderror
</div>
