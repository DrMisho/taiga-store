@props(['value', 'time' => true])

{{-- Timestamps are stored in UTC and shown in the marketplace's own timezone. --}}
@if ($value)
    <time datetime="{{ $value->toIso8601String() }}" class="ltr-text whitespace-nowrap">{{ $value->copy()->timezone(config('marketplace.display_timezone'))->format($time ? 'Y-m-d H:i' : 'Y-m-d') }}</time>
@else
    —
@endif
