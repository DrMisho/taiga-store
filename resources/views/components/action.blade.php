@props(['action', 'method' => 'POST', 'confirm' => null, 'variant' => 'secondary', 'size' => 'sm', 'icon' => null, 'fields' => []])

{{--
    A state-changing action is always a form with a CSRF token, never a link.
    `confirm` asks first (progressive enhancement); `fields` adds hidden inputs.
--}}
<form method="POST" action="{{ $action }}" class="inline" @if ($confirm) data-confirm="{{ $confirm }}" @endif>
    @csrf
    @unless ($method === 'POST')
        @method($method)
    @endunless
    @foreach ($fields as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach
    <x-button :variant="$variant" :size="$size" :icon="$icon" {{ $attributes }}>{{ $slot }}</x-button>
</form>
