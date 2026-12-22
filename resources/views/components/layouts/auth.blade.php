{{-- Page skeleton of the login, registration and password pages: a centred card under the logo, without the shop header.
     Slot: scripts (at the end of <body>). --}}
@props(['title'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layout.partials.head')
</head>
<body class="font-sans bg-linear-to-br from-indigo-50 to-purple-50 text-gray-900">
    @include('layout.partials.demo-banner')
    <main class="min-h-screen flex items-center justify-center p-4">
        <div class="w-full max-w-md">
            <div class="text-center mb-8">
                <a href="{{ route('home') }}" class="inline-block">
                    <img src="{{ asset('images/logo.png') }}" alt="{{ __('Logo') }}" class="h-12 mx-auto"/>
                </a>
            </div>

            {{ $slot }}
            @include('layout.partials.locale-switcher', ['variant' => 'compact'])
        </div>
    </main>
    {{ $scripts ?? '' }}
</body>
</html>
