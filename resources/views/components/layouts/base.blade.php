@props(['title'])

{{-- Document skeleton shared by the portal shell, the sign-in pages and the error pages. --}}
<!DOCTYPE html>
<html lang="ar" dir="rtl" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body {{ $attributes->merge(['class' => 'min-h-full bg-stone-50 font-sans text-stone-800 antialiased']) }}>
    {{ $slot }}
</body>
</html>
