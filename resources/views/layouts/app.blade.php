<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') | @endif Babji Trading LLC</title>
    <meta name="description" content="@yield('description', 'Babji Trading LLC: hardware, tools and furniture fittings supplier in Dubai, UAE. Trade pricing, warehousing and supply across the UAE.')">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-white font-sans text-gray-700 antialiased">
    <x-site.header />

    <main>
        @yield('content')
    </main>

    <x-site.footer />

    {{-- Livewire's script also boots Alpine, which powers the mobile menu. --}}
    @livewireScripts
</body>
</html>
