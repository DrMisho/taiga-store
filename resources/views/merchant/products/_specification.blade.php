{{-- One "preset dropdown (with custom fallback) / value" row of the specifications repeater. --}}
@php
    $customOption = \App\Support\ProductSpecifications::CUSTOM_OPTION;
    $groups = $specificationGroups ?? \App\Support\ProductSpecifications::grouped();
    $preset = isset($row['preset']) ? (string) $row['preset'] : null;
    $customName = isset($row['custom_name']) ? (string) $row['custom_name'] : '';
    $resolvedName = $preset !== null
        ? ($preset === $customOption ? $customName : $preset)
        : (string) ($row['name'] ?? '');
    $isCustom = $preset === $customOption
        || ($preset === null && $resolvedName !== '' && ! \App\Support\ProductSpecifications::isPreset($resolvedName));
@endphp

<div data-repeater-row class="flex items-start gap-2">
    <div class="grid flex-1 gap-2 sm:grid-cols-2">
        <div>
            <select name="specifications[{{ $index }}][preset]" data-spec-select aria-label="اختر اسم المواصفة" class="field-control">
                <option value="">اختر المواصفة...</option>
                @foreach ($groups as $groupLabel => $options)
                    <optgroup label="{{ $groupLabel }}">
                        @foreach ($options as $option)
                            <option value="{{ $option }}" @selected(! $isCustom && $resolvedName === $option)>{{ $option }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
                <option value="{{ $customOption }}" @selected($isCustom)>أخرى (كتابة مخصصة)...</option>
            </select>
            <div data-spec-custom-wrap @class(['mt-2', 'hidden' => ! $isCustom]) @if (! $isCustom) hidden @endif>
                <input type="text" name="specifications[{{ $index }}][custom_name]" value="{{ $isCustom ? $resolvedName : '' }}" maxlength="80"
                       placeholder="اكتب اسم المواصفة (مثال: نوع البطارية)" aria-label="اسم المواصفة المخصصة" data-spec-custom
                       class="field-control">
            </div>
            @error("specifications.{$index}.name")
                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <input type="text" name="specifications[{{ $index }}][value]" value="{{ $row['value'] ?? '' }}" maxlength="255"
                   placeholder="القيمة" aria-label="قيمة الخاصية" data-spec-value class="field-control">
            @error("specifications.{$index}.value")
                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>
    <button type="button" data-repeater-remove class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-lg text-stone-400 transition hover:bg-red-50 hover:text-red-600" aria-label="حذف المواصفة">
        <x-icon name="x" />
    </button>
</div>
