@use('App\Support\HomepageContent')
@php
    $c = HomepageContent::get();
    $isActive = function (string $url): bool {
        $path = trim(parse_url($url, PHP_URL_PATH) ?? '/', '/');
        return $path === '' ? request()->is('/') : request()->is($path, $path.'/*');
    };
@endphp
<header x-data="{ open: false }" class="relative z-40 bg-white">
    <div class="bg-brand-600 text-white">
        <div class="container-site flex h-[50px] items-center justify-between gap-4 lg:items-start lg:pt-[10px]">
            <p data-m="topbar-text" class="whitespace-pre text-[14px] leading-[normal] sm:text-[18px] xl:text-[22px] xl:leading-[29px]"><a href="tel:{{ preg_replace('/[^\d+]/', '', $c['topbar']['phone']) }}" class="hover:underline">{{ $c['topbar']['phone'] }}</a><span class="hidden sm:inline">  |  <a href="mailto:{{ $c['topbar']['email'] }}" class="hover:underline">{{ $c['topbar']['email'] }}</a></span></p>
            <ul class="flex items-center gap-[15px] lg:mt-[2px]">
                @foreach ($c['topbar']['social'] as $item)
                    <li>
                        <a href="{{ $item['url'] }}" @if ($item['url'] !== '#') target="_blank" rel="noopener" @endif aria-label="{{ $item['name'] }}" class="block transition hover:opacity-80">
                            <img data-m="social-{{ $loop->index }}" src="{{ HomepageContent::url($item['icon']) }}" alt="" class="block h-[27px] w-auto">
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="container-site flex items-center gap-3 py-3 lg:h-[150px] lg:gap-[20px] lg:pb-0 lg:pt-[10px]">
        <button type="button" class="-ml-2 grid h-10 w-10 place-items-center rounded-md text-ink hover:bg-gray-100 lg:hidden" x-on:click="open = !open" x-bind:aria-expanded="open" aria-label="Open menu">
            <svg x-show="!open" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
            <svg x-show="open" x-cloak class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" d="M6 18 18 6M6 6l12 12"/></svg>
        </button>

        <a href="{{ url('/') }}" class="shrink-0" aria-label="babji home">
            <img data-m="logo" src="{{ HomepageContent::url($c['header']['logo']) }}" alt="babji" class="h-[64px] w-auto lg:h-[120px] lg:w-[166px] lg:object-contain">
        </a>

        <form action="{{ route('products.index') }}" method="get" role="search" class="hidden max-w-[880px] flex-1 md:block">
            <label for="site-search" class="sr-only">Search products</label>
            <div class="relative">
                <button type="submit" class="absolute left-[14px] top-1/2 -translate-y-1/2 lg:left-[20px]" aria-label="Search">
                    <span class="mask-icon block size-[24px] bg-muted lg:size-[30px]" style="-webkit-mask-image: url('{{ asset('images/icons/search-mask.png') }}'); mask-image: url('{{ asset('images/icons/search-mask.png') }}');"></span>
                </button>
                <input data-m="search" id="site-search" name="q" type="search" value="{{ request()->routeIs('products.index') ? request('q') : '' }}" placeholder="{{ $c['header']['search_placeholder'] }}"
                    class="h-[48px] w-full rounded-[10px] border border-black/50 bg-black/5 pl-[50px] pr-4 text-[18px] font-extralight text-ink placeholder:text-muted focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/15 lg:h-[60px] lg:pl-[65px] lg:text-[24px] lg:leading-[31px]">
            </div>
        </form>

        <div class="ml-auto flex items-center gap-[14px] lg:gap-[20px]">
            <a href="{{ route('wishlist') }}" aria-label="Wishlist" class="transition hover:opacity-70">
                <img data-m="heart" src="{{ asset('images/icons/heart.png') }}" alt="" class="size-[26px] lg:size-[30px]">
            </a>
            <a href="{{ route('cart') }}" aria-label="Cart" class="transition hover:opacity-70">
                <img data-m="cart" src="{{ asset('images/icons/cart.png') }}" alt="" class="size-[26px] lg:size-[30px]">
            </a>
            <a data-m="quote-btn" href="{{ url($c['header']['quote_url']) }}" class="hidden h-[48px] items-center justify-center rounded-[10px] bg-brand-600 px-5 text-[18px] font-medium leading-[normal] text-white transition hover:bg-brand-700 sm:inline-flex lg:h-[60px] lg:w-[270px] lg:px-0 lg:text-[28px] lg:leading-[36px]">
                <span data-m="quote-text" data-mt>{{ $c['header']['quote_text'] }}</span>
            </a>
        </div>
    </div>

    <form action="{{ route('products.index') }}" method="get" role="search" class="container-site pb-4 md:hidden">
        <label for="site-search-mobile" class="sr-only">Search products</label>
        <div class="relative">
            <button type="submit" class="absolute left-[14px] top-1/2 -translate-y-1/2" aria-label="Search">
                <span class="mask-icon block size-[22px] bg-muted" style="-webkit-mask-image: url('{{ asset('images/icons/search-mask.png') }}'); mask-image: url('{{ asset('images/icons/search-mask.png') }}');"></span>
            </button>
            <input id="site-search-mobile" name="q" type="search" value="{{ request()->routeIs('products.index') ? request('q') : '' }}" placeholder="{{ $c['header']['search_placeholder'] }}"
                class="h-[48px] w-full rounded-[10px] border border-black/50 bg-black/5 pl-[48px] pr-4 text-[16px] font-extralight placeholder:text-muted focus:border-brand-600 focus:outline-none">
        </div>
    </form>

    <img data-m="divider" src="{{ asset('images/divider-header.svg') }}" alt="" class="block h-px w-full">

    <nav class="hidden lg:block" aria-label="Main">
        <ul class="flex h-[69px] items-start justify-center pt-[19px] gap-x-[80px] text-[22px] leading-[29px]">
            @foreach ($c['nav'] as $item)
                @php($active = $isActive($item['url']))
                <li>
                    <a data-m="nav-{{ $loop->index }}" data-mt href="{{ url($item['url']) }}" @if ($active) aria-current="page" @endif
                        class="{{ $active ? 'text-brand-600' : 'text-ink hover:text-brand-600' }} transition">{{ $item['label'] }}</a>
                </li>
            @endforeach
        </ul>
    </nav>

    <div x-show="open" x-cloak x-transition.opacity class="absolute inset-x-0 top-full border-b border-gray-200 bg-white shadow-lg lg:hidden">
        <ul class="container-site py-3 text-[17px]">
            @foreach ($c['nav'] as $item)
                <li>
                    <a href="{{ url($item['url']) }}" class="block rounded-md px-3 py-2.5 {{ $isActive($item['url']) ? 'bg-brand-50 text-brand-600' : 'text-ink hover:bg-gray-50' }}">{{ $item['label'] }}</a>
                </li>
            @endforeach
            <li class="pt-2 sm:hidden">
                <a href="{{ url($c['header']['quote_url']) }}" class="flex h-12 items-center justify-center rounded-[10px] bg-brand-600 font-medium text-white">{{ $c['header']['quote_text'] }}</a>
            </li>
        </ul>
    </div>
</header>
