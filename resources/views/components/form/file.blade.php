@props(['name', 'label' => null, 'hint' => null, 'required' => false, 'multiple' => false, 'current' => null])

@php
    $errorKey = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $previewId = 'preview-'.str_replace('.', '-', $errorKey);
    $maxMegabytes = (int) (config('marketplace.limits.image_kilobytes') / 1024);
@endphp

{{-- Image upload with the current image and a live preview of the new choice. --}}
<x-form.field :name="$name" :label="$label" :required="$required"
              :hint="trim($hint.' الصيغ المقبولة: JPG أو PNG أو WebP، بحد أقصى '.$maxMegabytes.' ميغابايت.')">
    <div class="flex flex-wrap items-center gap-4">
        <div id="{{ $previewId }}" class="flex flex-wrap gap-2">
            @if ($current)
                <img src="{{ $current }}" alt="" class="h-20 w-20 rounded-lg border border-stone-200 object-cover">
            @endif
        </div>
        <input type="file" name="{{ $multiple ? $name.'[]' : $name }}" id="{{ $errorKey }}"
               accept="image/jpeg,image/png,image/webp" data-preview="#{{ $previewId }}"
               @if ($multiple) multiple @endif @required($required)
               {{ $attributes->class(['block min-w-0 flex-1 text-sm text-stone-600 file:me-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100']) }}>
    </div>
    @if ($multiple)
        @error($errorKey.'.*')
            <p class="text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    @endif
</x-form.field>
