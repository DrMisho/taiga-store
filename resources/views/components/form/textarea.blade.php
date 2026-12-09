@props(['name', 'label' => null, 'hint' => null, 'value' => null, 'required' => false, 'rows' => 4])

<x-form.field :name="$name" :label="$label" :hint="$hint" :required="$required">
    <textarea name="{{ $name }}" id="{{ $name }}" rows="{{ $rows }}" @required($required)
              aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
              {{ $attributes->class(['field-control']) }}>{{ old($name, $value) }}</textarea>
</x-form.field>
