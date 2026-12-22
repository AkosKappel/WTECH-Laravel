{{-- Page skeleton of the shop and the admin zone: header, the page itself, footer.
     Slots: head (extra tags in <head>) and scripts (after the footer). --}}
@props([
    'title', 'description' => null, 'image' => null, 'canonical' => null, 'robots' => null,
    'bodyClass' => 'font-sans bg-gray-50 flex flex-col min-h-screen',
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layout.partials.head')
    {{ $head ?? '' }}
</head>
<body class="{{ $bodyClass }}">
    @include('layout.partials.header')

    {{ $slot }}

    @include('layout.partials.footer')
    {{ $scripts ?? '' }}
</body>
</html>
