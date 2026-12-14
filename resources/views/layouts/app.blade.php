<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') | @endif Babji Trading LLC</title>
    <meta name="description" content="@yield('description', 'Babji Trading LLC: hardware, tools and furniture fittings supplier in Dubai, UAE. Trade pricing, warehousing and supply across the UAE.')">
    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-white font-sans text-ink antialiased">
    <x-site.header />

    <main>
        @yield('content')
    </main>

    <x-site.footer />

    {{-- Livewire's script also boots Alpine, which powers the mobile menu. --}}
    @livewireScripts
    @if (app()->isLocal() && request()->has('measure'))
        {{-- Local-only layout probe used for Figma comparison: writes element boxes into #measure. --}}
        <style>html { scrollbar-width: none; }</style>
        <script>
            window.addEventListener('load', async () => {
                await document.fonts.ready;
                const out = {};
                document.querySelectorAll('[data-m]').forEach((el) => {
                    let r;
                    if (el.hasAttribute('data-mt')) { const range = document.createRange(); range.selectNodeContents(el); r = range.getBoundingClientRect(); }
                    else { r = el.getBoundingClientRect(); }
                    out[el.dataset.m] = [+(r.left + scrollX).toFixed(1), +(r.top + scrollY).toFixed(1), +r.width.toFixed(1), +r.height.toFixed(1)];
                });
                out.__page = [document.documentElement.scrollWidth, document.documentElement.scrollHeight];
                const pre = document.createElement('pre'); pre.id = 'measure'; pre.textContent = JSON.stringify(out); document.body.appendChild(pre);
            });
        </script>
    @endif
</body>
</html>
