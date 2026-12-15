@use('App\Support\HomepageContent')
@php
    $c = HomepageContent::get();
    $loginEnabled = (bool) ($c['header']['login_enabled'] ?? true);
    $loginText = trim((string) ($c['header']['login_text'] ?? '')) ?: 'Login';
    $loginUrl = trim((string) ($c['header']['login_url'] ?? '')) ?: '/login';
    // Categories flagged "Show in menu" in the admin: shown as a dropdown under the Products link.
    $menuCategories = \App\Models\Category::menuTree();
    $isProductsLink = fn (string $url): bool => trim(parse_url($url, PHP_URL_PATH) ?? '', '/') === 'products';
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
                            <span data-m="social-{{ $loop->index }}" class="fa-social"><i class="{{ HomepageContent::socialIconClass($item['icon'] ?? null, $item['name'] ?? null) }}" aria-hidden="true"></i></span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="container-site flex items-center gap-3 py-3 lg:h-[150px] lg:gap-[20px] lg:pb-0 lg:pt-[10px]">
        <button type="button" class="-ml-2 grid h-10 w-10 place-items-center rounded-md text-ink hover:bg-gray-100 lg:hidden" x-on:click="open = !open" x-bind:aria-expanded="open" aria-label="Open menu">
            <i x-show="!open" class="fa-solid fa-bars text-[26px]" aria-hidden="true"></i>
            <span x-show="open" x-cloak class="grid h-7 w-7 place-items-center"><i class="fa-solid fa-xmark text-[26px]" aria-hidden="true"></i></span>
        </button>

        <a href="{{ url('/') }}" class="shrink-0" aria-label="babji home">
            <img data-m="logo" src="{{ HomepageContent::url($c['header']['logo']) }}" alt="babji" class="h-[64px] w-auto lg:h-[120px] lg:w-[166px] lg:object-contain">
        </a>

        <form action="{{ route('products.index') }}" method="get" role="search" class="hidden max-w-[880px] flex-1 md:block">
            <label for="site-search" class="sr-only">Search products</label>
            <div class="relative">
                <button type="submit" class="absolute left-[14px] top-1/2 -translate-y-1/2 lg:left-[20px]" aria-label="Search">
                    <span class="block size-[24px] text-[22px] text-muted lg:size-[30px] lg:text-[28px]"><i class="fa-solid fa-magnifying-glass fa-fit icon-soft" aria-hidden="true"></i></span>
                </button>
                <input data-m="search" id="site-search" name="q" type="search" value="{{ request()->routeIs('products.index') ? request('q') : '' }}" placeholder="{{ $c['header']['search_placeholder'] }}"
                    class="h-[48px] w-full rounded-[10px] border border-black/50 bg-black/5 pl-[50px] pr-4 text-[18px] font-extralight text-ink placeholder:text-muted focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/15 lg:h-[60px] lg:pl-[65px] lg:text-[24px] lg:leading-[31px]">
            </div>
        </form>

        <div class="ml-auto flex items-center gap-[14px] lg:gap-[20px]">
            <a href="{{ route('wishlist') }}" aria-label="Wishlist" class="transition hover:opacity-70">
                <span data-m="heart" class="block size-[26px] text-[25px] text-ink lg:size-[30px] lg:text-[29px]"><i class="fa-regular fa-heart fa-fit" aria-hidden="true"></i></span>
            </a>
            <a href="{{ route('cart') }}" aria-label="Cart" class="transition hover:opacity-70">
                <span data-m="cart" class="block size-[26px] text-[25px] text-ink lg:size-[30px] lg:text-[29px]"><i class="fa-solid fa-cart-shopping fa-fit icon-soft" aria-hidden="true"></i></span>
            </a>
            @if ($loginEnabled)
                {{-- Secondary/outline button beside Request a Quote; green only on hover/focus. --}}
                <a data-m="login-btn" href="{{ url($loginUrl) }}" class="hidden h-[48px] items-center justify-center gap-[8px] rounded-[10px] border-[1.5px] border-muted bg-white px-5 text-[18px] font-medium leading-[normal] text-ink transition duration-200 ease-out hover:border-brand-600 hover:bg-brand-600 hover:text-white focus-visible:border-brand-600 focus-visible:bg-brand-600 focus-visible:text-white focus-visible:outline-none sm:inline-flex lg:h-[60px] lg:px-[26px] lg:text-[28px] lg:leading-[36px]">
                    <i class="fa-regular fa-user text-[16px] lg:text-[22px]" aria-hidden="true"></i><span data-m="login-text" data-mt>{{ $loginText }}</span>
                </a>
            @endif
            <a data-m="quote-btn" href="{{ url($c['header']['quote_url']) }}" class="hidden h-[48px] items-center justify-center rounded-[10px] bg-brand-600 px-5 text-[18px] font-medium leading-[normal] text-white transition hover:bg-brand-700 sm:inline-flex lg:h-[60px] lg:w-[270px] lg:px-0 lg:text-[28px] lg:leading-[36px]">
                <span data-m="quote-text" data-mt>{{ $c['header']['quote_text'] }}</span>
            </a>
        </div>
    </div>

    <form action="{{ route('products.index') }}" method="get" role="search" class="container-site pb-4 md:hidden">
        <label for="site-search-mobile" class="sr-only">Search products</label>
        <div class="relative">
            <button type="submit" class="absolute left-[14px] top-1/2 -translate-y-1/2" aria-label="Search">
                <span class="block size-[22px] text-[20px] text-muted"><i class="fa-solid fa-magnifying-glass fa-fit icon-soft" aria-hidden="true"></i></span>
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
                @php($hasMenu = $menuCategories->isNotEmpty() && $isProductsLink($item['url']))
                <li @if ($hasMenu) class="group relative" @endif>
                    <a data-m="nav-{{ $loop->index }}" data-mt href="{{ url($item['url']) }}" @if ($active) aria-current="page" @endif
                        class="{{ $active ? 'text-brand-600' : 'text-ink hover:text-brand-600' }} transition">{{ $item['label'] }}</a>
                    @if ($hasMenu)
                        {{-- Hover/focus dropdown; takes no space until opened, so the header layout is unchanged. --}}
                        <div class="invisible absolute left-1/2 top-full z-50 w-[340px] -translate-x-1/2 pt-[10px] opacity-0 transition duration-150 group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100">
                            <ul class="max-h-[70vh] overflow-y-auto rounded-[10px] border border-muted bg-white py-2 text-[18px] leading-[normal] shadow-[3px_3px_20px_0px_#00000033]">
                                @foreach ($menuCategories as $menuCategory)
                                    <li>
                                        <a href="{{ route('products.index', ['category' => $menuCategory->slug]) }}" class="block px-5 py-2 text-ink transition hover:bg-brand-50 hover:text-brand-600">{{ $menuCategory->name }}</a>
                                        @foreach ($menuCategory->children as $menuSub)
                                            <a href="{{ route('products.index', ['category' => $menuSub->slug]) }}" class="block py-1.5 pl-9 pr-5 text-[16px] font-light text-ink transition hover:bg-brand-50 hover:text-brand-600">{{ $menuSub->name }}</a>
                                        @endforeach
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>

    <div x-show="open" x-cloak x-transition.opacity class="absolute inset-x-0 top-full border-b border-gray-200 bg-white shadow-lg lg:hidden">
        <ul class="container-site py-3 text-[17px]">
            @foreach ($c['nav'] as $item)
                <li>
                    <a href="{{ url($item['url']) }}" class="block rounded-md px-3 py-2.5 {{ $isActive($item['url']) ? 'bg-brand-50 text-brand-600' : 'text-ink hover:bg-gray-50' }}">{{ $item['label'] }}</a>
                    @if ($menuCategories->isNotEmpty() && $isProductsLink($item['url']))
                        <ul class="mb-1 ml-4 border-l border-muted/40 pl-2 text-[16px]">
                            @foreach ($menuCategories as $menuCategory)
                                <li>
                                    <a href="{{ route('products.index', ['category' => $menuCategory->slug]) }}" class="block rounded-md px-3 py-2 text-ink hover:bg-gray-50">{{ $menuCategory->name }}</a>
                                    @foreach ($menuCategory->children as $menuSub)
                                        <a href="{{ route('products.index', ['category' => $menuSub->slug]) }}" class="block rounded-md py-1.5 pl-8 pr-3 text-[15px] font-light text-ink hover:bg-gray-50">{{ $menuSub->name }}</a>
                                    @endforeach
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
            @if ($loginEnabled)
                <li class="pt-2 sm:hidden">
                    <a href="{{ url($loginUrl) }}" class="flex h-12 items-center justify-center gap-2 rounded-[10px] border-[1.5px] border-muted bg-white font-medium text-ink transition duration-200 hover:border-brand-600 hover:bg-brand-600 hover:text-white"><i class="fa-regular fa-user" aria-hidden="true"></i>{{ $loginText }}</a>
                </li>
            @endif
            <li class="pt-2 sm:hidden">
                <a href="{{ url($c['header']['quote_url']) }}" class="flex h-12 items-center justify-center rounded-[10px] bg-brand-600 font-medium text-white">{{ $c['header']['quote_text'] }}</a>
            </li>

        </ul>
    </div>
</header>

