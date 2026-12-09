{{-- One "name / value" row of the specifications repeater. --}}
<div data-repeater-row class="flex items-start gap-2">
    <div class="grid flex-1 gap-2 sm:grid-cols-2">
        <div>
            <input type="text" name="specifications[{{ $index }}][name]" value="{{ $row['name'] ?? '' }}" maxlength="80"
                   placeholder="الخاصية" aria-label="اسم الخاصية" class="field-control">
            @error("specifications.{$index}.name")
                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <input type="text" name="specifications[{{ $index }}][value]" value="{{ $row['value'] ?? '' }}" maxlength="255"
                   placeholder="القيمة" aria-label="قيمة الخاصية" class="field-control">
            @error("specifications.{$index}.value")
                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>
    <button type="button" data-repeater-remove class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-lg text-stone-400 transition hover:bg-red-50 hover:text-red-600" aria-label="حذف المواصفة">
        <x-icon name="x" />
    </button>
</div>
