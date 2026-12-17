<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') | @endif Babji Trading LLC</title>
    <meta name="description" content="@yield('description', 'Babji Trading LLC: hardware, tools and furniture fittings supplier in Dubai, UAE. Trade pricing, warehousing and supply across the UAE.')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:site_name" content="Babji Trading LLC">
    <meta property="og:title" content="@hasSection('title')@yield('title') | @endif Babji Trading LLC">
    <meta property="og:description" content="@yield('description', 'Babji Trading LLC: hardware, tools and furniture fittings supplier in Dubai, UAE. Trade pricing, warehousing and supply across the UAE.')">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    <meta property="og:image" content="@yield('og_image', asset('images/logo.png'))">
    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @yield('page_head')
    <script>
        /* Fit the 1920px layout to the visible width (not 100vw, which includes the scrollbar). */
        (function () {
            function setBabjiZoom() {
                var w = document.documentElement.clientWidth;
                if (w >= 1024 && w < 1920) {
                    document.documentElement.style.setProperty('--babji-zoom', String(w / 1920));
                } else {
                    document.documentElement.style.removeProperty('--babji-zoom');
                }
            }
            setBabjiZoom();
            window.addEventListener('resize', setBabjiZoom);
        })();
    </script>
</head>
<body class="min-h-screen bg-white font-sans text-ink antialiased">
    <x-site.header />

    {{-- Clip sideways overflow here (not on body) so sticky header keeps working. --}}
    <main class="relative z-0 overflow-x-clip">
        @yield('content')
    </main>

    <x-site.footer />

    @php($general = \App\Support\SiteContent::get())
    @if (! empty($general['show_floating_whatsapp']))
        <a href="{{ \App\Support\SiteContent::whatsappUrl('Hello, I would like to enquire about Babji products.') }}"
            target="_blank" rel="noopener"
            class="fixed bottom-6 right-4 z-[190] mb-[env(safe-area-inset-bottom)] grid size-[52px] place-items-center rounded-full bg-[#25d366] text-white shadow-lg transition hover:scale-105 max-md:bottom-28 lg:right-6 lg:size-[56px]"
            aria-label="{{ $general['whatsapp_label'] ?? 'WhatsApp' }}">
            <i class="fa-brands fa-whatsapp text-[28px]" aria-hidden="true"></i>
        </a>
    @endif

    {{-- Livewire's script also boots Alpine, which powers the mobile menu. --}}
    @livewireScripts
    @yield('page_foot')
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
