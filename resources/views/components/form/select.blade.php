@props(['name', 'options', 'label' => null, 'hint' => null, 'value' => null, 'required' => false, 'placeholder' => null])

{{-- `options` is an array of value => label. --}}
<x-form.field :name="$name" :label="$label" :hint="$hint" :required="$required">
    <select name="{{ $name }}" id="{{ $name }}" @required($required)
            aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
            {{ $attributes->class(['field-control']) }}>
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) old($name, $value instanceof \BackedEnum ? $value->value : $value) === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
</x-form.field>
