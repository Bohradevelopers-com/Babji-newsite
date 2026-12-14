@php
    $nav = [
        ['label' => 'Home', 'route' => 'home'],
        ['label' => 'Products', 'route' => 'products.index'],
        ['label' => 'Brands', 'route' => 'brands'],
        ['label' => 'New Arrivals', 'route' => 'new-arrivals'],
        ['label' => 'Offers', 'route' => 'offers'],
        ['label' => 'About', 'route' => 'about'],
        ['label' => 'Contact', 'route' => 'contact'],
    ];
@endphp
<header x-data="{ open: false }" class="relative z-40 bg-white">
    <div class="bg-brand-600 text-xs text-white">
        <div class="mx-auto flex h-9 max-w-[1200px] items-center justify-between px-4">
            <div class="flex items-center gap-5">
                <a href="tel:+97142733291" class="flex items-center gap-1.5 hover:text-white/80">
                    <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.28 6.72 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.37c0-.52-.35-.97-.85-1.09l-4.42-1.1a1.13 1.13 0 0 0-1.17.42l-.97 1.29a1.13 1.13 0 0 1-1.21.38 12.04 12.04 0 0 1-7.14-7.14 1.13 1.13 0 0 1 .38-1.21l1.29-.97c.36-.27.52-.73.42-1.17l-1.1-4.42a1.13 1.13 0 0 0-1.09-.85H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z"/></svg>
                    +971 4 273 3291
                </a>
                <a href="mailto:sales@babji.com" class="hidden items-center gap-1.5 hover:text-white/80 sm:flex">
                    <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.24a2.25 2.25 0 0 1-1.07 1.92l-7.5 4.61a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.91V6.75"/></svg>
                    sales@babji.com
                </a>
            </div>
            <p class="hidden text-white/90 md:block">Hardware, tools &amp; furniture fittings &middot; Dubai, UAE</p>
        </div>
    </div>

    <div class="border-b border-gray-100">
        <div class="mx-auto flex h-20 max-w-[1200px] items-center gap-3 px-4 lg:gap-8">
            <button type="button" class="-ml-2 grid h-10 w-10 place-items-center rounded-md text-gray-700 hover:bg-gray-100 lg:hidden" x-on:click="open = !open" x-bind:aria-expanded="open" aria-label="Open menu">
                <span x-show="!open"><svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg></span>
                <span x-show="open" x-cloak><svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></span>
            </button>

            <a href="{{ route('home') }}" class="shrink-0" aria-label="babji home">
                <x-site.logo class="h-9 w-auto sm:h-10" />
            </a>

            <form action="{{ route('products.index') }}" method="get" role="search" class="mx-auto hidden max-w-xl flex-1 md:block">
                <label for="site-search" class="sr-only">Search products</label>
                <div class="relative">
                    <input id="site-search" name="q" type="search" value="{{ request()->routeIs('products.index') ? request('q') : '' }}" placeholder="Search by product name or SKU"
                        class="h-11 w-full rounded-full border border-gray-200 bg-gray-50 pl-5 pr-12 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-4 focus:ring-brand-600/10">
                    <button type="submit" class="absolute right-1.5 top-1.5 grid h-8 w-8 place-items-center rounded-full bg-brand-600 text-white hover:bg-brand-700" aria-label="Search">
                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.2-5.2m0 0A7.5 7.5 0 1 0 5.2 5.2a7.5 7.5 0 0 0 10.6 10.6Z"/></svg>
                    </button>
                </div>
            </form>

            <div class="ml-auto flex items-center gap-1 sm:gap-2 md:ml-0">
                <a href="{{ route('wishlist') }}" class="grid h-10 w-10 place-items-center rounded-full text-gray-700 hover:bg-brand-50 hover:text-brand-600" aria-label="Wishlist">
                    <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.49-2.1-4.5-4.69-4.5-1.93 0-3.6 1.13-4.31 2.73-.72-1.6-2.38-2.73-4.31-2.73C5.1 3.75 3 5.76 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/></svg>
                </a>
                <a href="{{ route('cart') }}" class="grid h-10 w-10 place-items-center rounded-full text-gray-700 hover:bg-brand-50 hover:text-brand-600" aria-label="Cart">
                    <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.39c.51 0 .95.34 1.09.83l.38 1.44m0 0L6.6 11.7a3 3 0 0 0 2.9 2.3h8.08a3 3 0 0 0 2.9-2.24l1.27-4.77a1 1 0 0 0-.97-1.24H5.11Zm3.24 15a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Zm10.5 0a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Z"/></svg>
                </a>
                <a href="{{ route('quote') }}" class="ml-1 hidden h-10 items-center rounded-full bg-brand-600 px-5 text-sm font-semibold text-white shadow-sm hover:bg-brand-700 sm:inline-flex">
                    Request a Quote
                </a>
            </div>
        </div>

        <form action="{{ route('products.index') }}" method="get" role="search" class="px-4 pb-4 md:hidden">
            <label for="site-search-mobile" class="sr-only">Search products</label>
            <div class="relative">
                <input id="site-search-mobile" name="q" type="search" value="{{ request()->routeIs('products.index') ? request('q') : '' }}" placeholder="Search by product name or SKU"
                    class="h-11 w-full rounded-full border border-gray-200 bg-gray-50 pl-5 pr-12 text-sm placeholder:text-gray-400 focus:border-brand-600 focus:bg-white focus:outline-none">
                <button type="submit" class="absolute right-1.5 top-1.5 grid h-8 w-8 place-items-center rounded-full bg-brand-600 text-white" aria-label="Search">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.2-5.2m0 0A7.5 7.5 0 1 0 5.2 5.2a7.5 7.5 0 0 0 10.6 10.6Z"/></svg>
                </button>
            </div>
        </form>
    </div>

    <nav class="hidden border-b border-gray-100 lg:block" aria-label="Main">
        <ul class="mx-auto flex h-12 max-w-[1200px] items-stretch justify-center gap-10 px-4 text-sm font-medium">
            @foreach ($nav as $item)
                @php($active = request()->routeIs($item['route']))
                <li class="flex">
                    <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                        class="relative flex items-center {{ $active ? 'text-brand-600 after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:rounded-full after:bg-brand-600' : 'text-gray-700 hover:text-brand-600' }}">
                        {{ $item['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <div x-show="open" x-cloak x-transition.opacity class="absolute inset-x-0 top-full border-b border-gray-200 bg-white shadow-lg lg:hidden">
        <ul class="px-4 py-3 text-sm font-medium">
            @foreach ($nav as $item)
                <li>
                    <a href="{{ route($item['route']) }}" class="block rounded-md px-3 py-2.5 {{ request()->routeIs($item['route']) ? 'bg-brand-50 text-brand-700' : 'text-gray-700 hover:bg-gray-50' }}">{{ $item['label'] }}</a>
                </li>
            @endforeach
            <li class="pt-2 sm:hidden">
                <a href="{{ route('quote') }}" class="flex h-11 items-center justify-center rounded-full bg-brand-600 font-semibold text-white">Request a Quote</a>
            </li>
        </ul>
    </div>
</header>
