{{-- One-time messages set by controllers and by BusinessException. --}}
@if (session('success'))
    <x-alert tone="success">{{ session('success') }}</x-alert>
@endif

@if (session('error'))
    <x-alert tone="danger">{{ session('error') }}</x-alert>
@endif

@if (session('status'))
    <x-alert tone="info">{{ session('status') }}</x-alert>
@endif
