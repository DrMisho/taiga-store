@props(['name', 'label' => null, 'hint' => null, 'type' => 'text', 'value' => null, 'required' => false, 'ltr' => false])

@php($errorKey = trim(str_replace(['[', ']'], ['.', ''], $name), '.'))

<x-form.field :name="$name" :label="$label" :hint="$hint" :required="$required" :class="$attributes->get('wrapper-class')">
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $errorKey }}"
           {{-- Passwords are never echoed back into the page. --}}
           @unless ($type === 'password') value="{{ old($errorKey, $value) }}" @endunless
           @required($required)
           aria-invalid="{{ $errors->has($errorKey) ? 'true' : 'false' }}"
           {{ $attributes->except('wrapper-class')->class(['field-control', 'ltr-text text-start' => $ltr || in_array($type, ['email', 'tel', 'password', 'number'])]) }}>
</x-form.field>
