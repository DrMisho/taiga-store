@props(['name', 'options', 'label'])

{{-- A <select> inside <x-filters>; the first option clears the filter. --}}
<div class="min-w-40">
    <label for="filter-{{ $name }}" class="sr-only">{{ $label }}</label>
    <select name="{{ $name }}" id="filter-{{ $name }}" class="field-control">
        <option value="">{{ $label }}: الكل</option>
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected((string) request($name) === (string) $value)>{{ $text }}</option>
        @endforeach
    </select>
</div>
