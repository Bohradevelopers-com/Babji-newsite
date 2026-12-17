@use('App\Models\Category')
@use('App\Models\Menu')
@use('App\Support\HomepageContent')
@php
    $c = HomepageContent::get();
    $loginEnabled = (bool) ($c['header']['login_enabled'] ?? true);
    $loginText = trim((string) ($c['header']['login_text'] ?? '')) ?: 'Login';
    $loginUrl = trim((string) ($c['header']['login_url'] ?? '')) ?: '/login';
    $customer = auth('customer')->user();
    $cartEnabled = \App\Support\SiteContent::cartEnabled();
    $cartCount = $cartEnabled ? \App\Support\Cart::count() : 0;
    $menuItems = Menu::tree('main-menu');
    // Fallback if menus table not seeded yet.
    if ($menuItems->isEmpty() && ! empty($c['nav'])) {
        $menuItems = collect($c['nav'])->map(function (array $item) {
            return (object) [
                'title' => $item['label'] ?? 'Link',
                'type' => $item['type'] ?? 'custom',
                'css_class' => null,
                'children' => collect(),
                'href' => HomepageContent::navHref($item),
                'opensInNewTab' => ! empty($item['new_tab']),
                'path' => (string) (parse_url($item['url'] ?? '/', PHP_URL_PATH) ?: '/'),
            ];
        });
    } else {
        $menuItems = $menuItems->map(function ($item) {
            $href = $item->href ?? null;
            $path = '/';
            if ($href) {
                $path = (string) (parse_url($href, PHP_URL_PATH) ?: '/');
            }

            return (object) [
                'title' => $item->title,
                'type' => $item->type,
                'css_class' => $item->css_class,
                'children' => $item->children,
                'href' => $href,
                'opensInNewTab' => (bool) ($item->opensInNewTab ?? false),
                'path' => $path,
            ];
        });
    }
    $menuCategories = Category::menuTree();
    $isProductsLink = fn (string $path): bool => trim($path, '/') === 'products';
    $isActive = function (string $path): bool {
        $path = trim($path, '/');
        return $path === '' ? request()->is('/') : request()->is($path, $path.'/*');
    };
@endphp
<header
    x-data="{ open: false, stuck: false }"
    x-init="stuck = window.scrollY > 8; window.addEventListener('scroll', () => { stuck = window.scrollY > 8 }, { passive: true })"
    class="sticky top-0 z-[200] bg-white transition-[box-shadow,border-color] duration-200"
    x-bind:class="stuck ? 'shadow-[0_4px_24px_rgba(0,0,0,0.08)] border-b border-black/5' : 'border-b border-transparent'"
>
    {{-- Collapse the top bar while stuck so product actions stay clear of the sticky header. --}}
    <div
        class="overflow-hidden bg-brand-600 text-white transition-[max-height,opacity] duration-200 ease-out"
        x-bind:class="stuck ? 'max-h-0 opacity-0' : 'max-h-[50px] opacity-100'"
        x-bind:aria-hidden="stuck"
    >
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

    <div
        class="container-site flex items-center gap-3 transition-[height,padding] duration-200 ease-out lg:gap-[20px]"
        x-bind:class="stuck ? 'py-2 lg:h-[84px] lg:pb-2 lg:pt-2' : 'py-3 lg:h-[150px] lg:pb-0 lg:pt-[10px]'"
    >
        <button type="button" class="-ml-2 grid h-10 w-10 place-items-center rounded-md text-ink hover:bg-gray-100 lg:hidden" x-on:click="open = !open" x-bind:aria-expanded="open" aria-label="Open menu">
            <i x-show="!open" class="fa-solid fa-bars text-[26px]" aria-hidden="true"></i>
            <span x-show="open" x-cloak class="grid h-7 w-7 place-items-center"><i class="fa-solid fa-xmark text-[26px]" aria-hidden="true"></i></span>
        </button>

        <a href="{{ url('/') }}" class="shrink-0" aria-label="babji home">
            <img
                data-m="logo"
                src="{{ HomepageContent::url($c['header']['logo']) }}"
                alt="babji"
                class="w-auto object-contain transition-[height,width] duration-200 ease-out"
                x-bind:class="stuck ? 'h-[48px] lg:h-[56px] lg:w-auto' : 'h-[64px] lg:h-[120px] lg:w-[166px]'"
            >
        </a>

        <form action="{{ route('products.index') }}" method="get" role="search" class="hidden max-w-[880px] flex-1 md:block">
            <label for="site-search" class="sr-only">Search products</label>
            <div class="relative">
                <button type="submit" class="absolute left-[14px] top-1/2 -translate-y-1/2 lg:left-[20px]" aria-label="Search">
                    <span
                        class="block text-muted transition-[width,height,font-size] duration-200 ease-out"
                        x-bind:class="stuck ? 'size-[22px] text-[20px] lg:size-[24px] lg:text-[22px]' : 'size-[24px] text-[22px] lg:size-[30px] lg:text-[28px]'"
                    ><i class="fa-solid fa-magnifying-glass fa-fit icon-soft" aria-hidden="true"></i></span>
                </button>
                <input data-m="search" id="site-search" name="q" type="search" value="{{ request()->routeIs('products.index') ? request('q') : '' }}" placeholder="{{ $c['header']['search_placeholder'] }}"
                    class="w-full rounded-[10px] border border-black/50 bg-black/5 pr-4 font-extralight text-ink placeholder:text-muted transition-[height,padding,font-size] duration-200 ease-out focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/15"
                    x-bind:class="stuck ? 'h-[44px] pl-[48px] text-[16px] lg:h-[48px] lg:pl-[56px] lg:text-[18px]' : 'h-[48px] pl-[50px] text-[18px] lg:h-[60px] lg:pl-[65px] lg:text-[24px] lg:leading-[31px]'">
            </div>
        </form>

        <div class="ml-auto flex shrink-0 items-center gap-[14px] lg:gap-[20px]">
            <a href="{{ route('wishlist') }}" aria-label="Wishlist" class="relative inline-flex size-[26px] shrink-0 items-center justify-center text-ink transition hover:opacity-70 lg:size-[30px]" x-data="{ count: 0 }" x-init="
                const read = () => { try { count = (JSON.parse(localStorage.getItem('babji_wishlist') || '[]') || []).length } catch (e) { count = 0 } };
                read(); window.addEventListener('babji-wishlist-changed', read); window.addEventListener('storage', read);
            ">
                <span data-m="heart" class="block size-[26px] text-[25px] leading-none lg:size-[30px] lg:text-[29px]"><i class="fa-regular fa-heart fa-fit" aria-hidden="true"></i></span>
                <span x-show="count > 0" x-cloak class="cart-badge" aria-hidden="true" x-text="count > 99 ? '99+' : count"></span>
            </a>
            @if ($cartEnabled)
                <a href="{{ route('cart') }}" aria-label="Cart{{ $cartCount ? " ({$cartCount})" : '' }}" class="relative inline-flex size-[26px] shrink-0 items-center justify-center text-ink transition hover:opacity-70 lg:size-[30px]">
                    <span class="block size-[26px] text-[25px] leading-none lg:size-[30px] lg:text-[29px]" aria-hidden="true">
                        <i class="fa-solid fa-cart-shopping fa-fit"></i>
                    </span>
                    @if ($cartCount > 0)
                        <span class="cart-badge" aria-hidden="true">{{ $cartCount > 99 ? '99+' : $cartCount }}</span>
                    @endif
                </a>
            @endif
            <a data-m="quote-btn-mobile" href="{{ url($c['header']['quote_url']) }}" aria-label="{{ $c['header']['quote_text'] }}" class="inline-flex h-10 shrink-0 items-center justify-center rounded-[10px] bg-brand-600 px-3 text-[13px] font-medium text-white transition hover:bg-brand-700 sm:hidden">
                Quote
            </a>
            <a
                data-m="quote-btn"
                href="{{ url($c['header']['quote_url']) }}"
                class="hidden shrink-0 items-center justify-center rounded-[10px] bg-brand-600 px-5 font-medium leading-[normal] text-white transition duration-200 ease-out hover:bg-brand-700 sm:inline-flex"
                x-bind:class="stuck ? 'h-[44px] text-[16px] lg:h-[48px] lg:w-[220px] lg:px-0 lg:text-[20px]' : 'h-[48px] text-[18px] lg:h-[60px] lg:w-[270px] lg:px-0 lg:text-[28px] lg:leading-[36px]'"
            >
                <span data-m="quote-text" data-mt>{{ $c['header']['quote_text'] }}</span>
            </a>
            @if ($customer)
                <div class="relative shrink-0" x-data="{ accountMenu: false }" x-on:keydown.escape.window="accountMenu = false">
                    <div class="flex items-center gap-2">
                        <a
                            href="{{ route('account.show') }}"
                            class="inline-flex max-w-[42vw] items-center gap-2 rounded-[10px] border-[1.5px] border-muted bg-white px-2.5 text-[14px] font-medium text-ink transition duration-200 ease-out hover:border-brand-600 hover:text-brand-600 sm:max-w-[200px] sm:px-4 sm:text-[16px] lg:max-w-[240px] lg:px-5"
                            title="{{ $customer->email }}"
                            x-bind:class="stuck ? 'h-10 lg:h-[48px] lg:text-[16px]' : 'h-10 sm:h-[48px] lg:h-[60px] lg:text-[20px]'"
                        >
                            <i class="fa-regular fa-user shrink-0 text-[16px] lg:text-[18px]" aria-hidden="true"></i>
                            <span class="truncate">My profile</span>
                        </a>
                        <button
                            type="button"
                            class="grid w-10 shrink-0 place-items-center rounded-[10px] border-[1.5px] border-muted bg-white text-ink transition duration-200 ease-out hover:border-brand-600 hover:text-brand-600 sm:w-[48px]"
                            x-bind:class="stuck ? 'h-10 lg:h-[48px] lg:w-[48px]' : 'h-10 sm:h-[48px] lg:h-[60px] lg:w-[60px]'"
                            x-on:click.stop="accountMenu = !accountMenu"
                            x-bind:aria-expanded="accountMenu"
                            aria-haspopup="menu"
                            aria-label="Account menu"
                        >
                            <i class="fa-solid fa-chevron-down text-[14px] transition" x-bind:class="accountMenu ? 'rotate-180' : ''" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div
                        x-show="accountMenu"
                        x-cloak
                        x-transition.opacity
                        x-on:click.outside="accountMenu = false"
                        class="absolute right-0 top-full z-[220] mt-2 w-[240px] overflow-hidden rounded-[10px] border border-muted bg-white py-2 shadow-[3px_3px_20px_0px_#00000033]"
                        role="menu"
                    >
                        <p class="truncate px-4 py-2 text-[13px] text-muted" title="{{ $customer->email }}">{{ $customer->name }}</p>
                        <a href="{{ route('account.show') }}" role="menuitem" class="block px-4 py-2.5 text-[15px] text-ink transition hover:bg-brand-50 hover:text-brand-600">My profile</a>
                        <a href="{{ route('account.edit') }}" role="menuitem" class="block px-4 py-2.5 text-[15px] text-ink transition hover:bg-brand-50 hover:text-brand-600">Edit profile</a>
                        <a href="{{ route('account.wishlist') }}" role="menuitem" class="block px-4 py-2.5 text-[15px] text-ink transition hover:bg-brand-50 hover:text-brand-600">Wishlist</a>
                        <a href="{{ route('account.purchases') }}" role="menuitem" class="block px-4 py-2.5 text-[15px] text-ink transition hover:bg-brand-50 hover:text-brand-600">Orders &amp; enquiries</a>
                        <form method="post" action="{{ route('logout') }}" class="mt-1 border-t border-muted/40 pt-1">
                            @csrf
                            <button type="submit" role="menuitem" class="block w-full px-4 py-2.5 text-left text-[15px] text-ink transition hover:bg-gray-50 hover:text-red-600">Logout</button>
                        </form>
                    </div>
                </div>
            @elseif ($loginEnabled)
                <a
                    data-m="login-btn"
                    href="{{ url($loginUrl) }}"
                    class="inline-flex shrink-0 items-center justify-center gap-[8px] rounded-[10px] border-[1.5px] border-muted bg-white px-3 text-[15px] font-medium leading-[normal] text-ink transition duration-200 ease-out hover:border-brand-600 hover:bg-brand-600 hover:text-white focus-visible:border-brand-600 focus-visible:bg-brand-600 focus-visible:text-white focus-visible:outline-none sm:px-5 sm:text-[18px] lg:px-[26px]"
                    x-bind:class="stuck ? 'h-10 lg:h-[48px] lg:text-[18px]' : 'h-10 sm:h-[48px] lg:h-[60px] lg:text-[28px] lg:leading-[36px]'"
                >
                    <i class="fa-regular fa-user text-[16px] lg:text-[22px]" aria-hidden="true"></i><span data-m="login-text" data-mt>{{ $loginText }}</span>
                </a>
            @endif
        </div>
    </div>

    <form
        action="{{ route('products.index') }}"
        method="get"
        role="search"
        class="container-site overflow-hidden transition-[max-height,padding,opacity] duration-200 ease-out md:hidden"
        x-bind:class="stuck ? 'max-h-0 pb-0 opacity-0' : 'max-h-[72px] pb-4 opacity-100'"
        x-bind:aria-hidden="stuck"
    >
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
        <ul
            class="flex items-start justify-center gap-x-[80px] text-[22px] leading-[29px] transition-[height,padding] duration-200 ease-out"
            x-bind:class="stuck ? 'h-[52px] pt-[12px]' : 'h-[69px] pt-[19px]'"
        >
            @foreach ($menuItems as $item)
                @php
                    $active = $isActive($item->path);
                    $childItems = $item->children ?? collect();
                    $useCategoryMega = $childItems->isEmpty() && $menuCategories->isNotEmpty() && $isProductsLink($item->path);
                    $hasMenu = $childItems->isNotEmpty() || $useCategoryMega || $item->type === 'none';
                @endphp
                <li @if ($hasMenu) class="group relative" @endif>
                    @if ($item->type === 'none' || ! $item->href)
                        <span data-m="nav-{{ $loop->index }}" data-mt class="{{ $item->css_class }} {{ $active ? 'text-brand-600' : 'text-ink' }} cursor-default">{{ $item->title }}</span>
                    @else
                        <a data-m="nav-{{ $loop->index }}" data-mt href="{{ $item->href }}" @if ($item->opensInNewTab) target="_blank" rel="noopener" @endif @if ($active) aria-current="page" @endif
                            class="{{ $item->css_class }} {{ $active ? 'text-brand-600' : 'text-ink hover:text-brand-600' }} transition">{{ $item->title }}</a>
                    @endif
                    @if ($childItems->isNotEmpty())
                        <div class="invisible absolute left-1/2 top-full z-[210] w-[340px] -translate-x-1/2 pt-[10px] opacity-0 transition duration-150 group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100">
                            <ul class="relative z-[210] max-h-[70vh] overflow-y-auto rounded-[10px] border border-muted bg-white py-2 text-[18px] leading-[normal] shadow-[3px_3px_20px_0px_#00000033]">
                                @foreach ($childItems as $child)
                                    @php
                                        $childHref = $child->href ?? null;
                                    @endphp
                                    <li>
                                        @if ($child->type === 'none' || ! $childHref)
                                            <span class="block px-5 py-2 text-ink">{{ $child->title }}</span>
                                        @else
                                            <a href="{{ $childHref }}" @if (! empty($child->opensInNewTab)) target="_blank" rel="noopener" @endif class="block px-5 py-2 text-ink transition hover:bg-brand-50 hover:text-brand-600">{{ $child->title }}</a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @elseif ($useCategoryMega)
                        <div class="invisible absolute left-1/2 top-full z-[210] w-[340px] -translate-x-1/2 pt-[10px] opacity-0 transition duration-150 group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100">
                            <ul class="relative z-[210] max-h-[70vh] overflow-y-auto rounded-[10px] border border-muted bg-white py-2 text-[18px] leading-[normal] shadow-[3px_3px_20px_0px_#00000033]">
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

    <div x-show="open" x-cloak x-transition.opacity class="absolute inset-x-0 top-full z-[210] max-h-[min(78vh,680px)] overflow-y-auto border-b border-black/10 bg-white shadow-[0_12px_32px_rgba(0,0,0,0.12)] lg:hidden">
        <nav class="px-3 py-3" aria-label="Mobile">
            <ul class="space-y-1">
                @foreach ($menuItems as $item)
                    @php
                        $childItems = $item->children ?? collect();
                        $useCategoryMega = $childItems->isEmpty() && $menuCategories->isNotEmpty() && $isProductsLink($item->path);
                        $hasSub = $childItems->isNotEmpty() || $useCategoryMega;
                        $itemActive = $isActive($item->path);
                    @endphp
                    <li @if ($hasSub) x-data="{ sub: false }" @endif class="rounded-[10px]">
                        <div
                            class="flex min-h-11 items-stretch overflow-hidden rounded-[10px] {{ $itemActive && ! $hasSub ? 'bg-brand-50' : '' }}"
                            @if ($hasSub) x-bind:class="sub ? 'bg-brand-50' : ''" @endif
                        >
                            @if ($item->type === 'none' || ! $item->href)
                                <span class="flex min-w-0 flex-1 items-center px-3.5 py-2.5 text-[16px] font-medium text-ink" @if ($hasSub) x-bind:class="sub ? 'text-brand-700' : ''" @endif>{{ $item->title }}</span>
                            @else
                                <a
                                    href="{{ $item->href }}"
                                    @if ($item->opensInNewTab) target="_blank" rel="noopener" @endif
                                    class="flex min-w-0 flex-1 items-center px-3.5 py-2.5 text-[16px] font-medium transition {{ $itemActive ? 'text-brand-600' : 'text-ink' }} hover:bg-black/[0.03]"
                                    @if ($hasSub) x-bind:class="sub ? 'text-brand-700' : ''" @endif
                                >{{ $item->title }}</a>
                            @endif
                            @if ($hasSub)
                                <button
                                    type="button"
                                    class="grid w-11 shrink-0 place-items-center border-l border-black/5 text-muted transition hover:bg-black/5 hover:text-ink"
                                    x-on:click.stop="sub = !sub"
                                    x-bind:aria-expanded="sub"
                                    aria-label="Toggle {{ $item->title }} submenu"
                                >
                                    <i class="fa-solid fa-chevron-down text-[13px] transition-transform duration-200" x-bind:class="sub ? 'rotate-180 text-brand-600' : ''" aria-hidden="true"></i>
                                </button>
                            @endif
                        </div>

                        @if ($childItems->isNotEmpty())
                            <ul x-show="sub" x-cloak x-transition.opacity class="mt-1 space-y-0.5 rounded-[10px] bg-gray-50/90 p-1.5">
                                @foreach ($childItems as $child)
                                    @php
                                        $childHref = $child->href ?? null;
                                        $grandChildren = $child->children ?? collect();
                                    @endphp
                                    <li @if ($grandChildren->isNotEmpty()) x-data="{ nested: false }" @endif>
                                        <div class="flex min-h-10 items-stretch overflow-hidden rounded-[8px]" @if ($grandChildren->isNotEmpty()) x-bind:class="nested ? 'bg-white shadow-sm' : ''" @endif>
                                            @if ($child->type === 'none' || ! $childHref)
                                                <span class="flex min-w-0 flex-1 items-center px-3 py-2 text-[15px] text-ink">{{ $child->title }}</span>
                                            @else
                                                <a href="{{ $childHref }}" @if (! empty($child->opensInNewTab)) target="_blank" rel="noopener" @endif class="flex min-w-0 flex-1 items-center px-3 py-2 text-[15px] text-ink transition hover:bg-white">{{ $child->title }}</a>
                                            @endif
                                            @if ($grandChildren->isNotEmpty())
                                                <button type="button" class="grid w-10 shrink-0 place-items-center border-l border-black/5 text-muted transition hover:bg-white hover:text-ink" x-on:click.stop="nested = !nested" x-bind:aria-expanded="nested" aria-label="Toggle {{ $child->title }} submenu">
                                                    <i class="fa-solid fa-chevron-down text-[12px] transition-transform duration-200" x-bind:class="nested ? 'rotate-180 text-brand-600' : ''" aria-hidden="true"></i>
                                                </button>
                                            @endif
                                        </div>
                                        @if ($grandChildren->isNotEmpty())
                                            <ul x-show="nested" x-cloak x-transition.opacity class="mt-0.5 space-y-0.5 pb-1 pl-3">
                                                @foreach ($grandChildren as $grand)
                                                    @php
                                                        $grandHref = $grand->href ?? null;
                                                    @endphp
                                                    <li>
                                                        @if ($grand->type === 'none' || ! $grandHref)
                                                            <span class="block rounded-[8px] px-3 py-2 text-[14px] font-light text-ink">{{ $grand->title }}</span>
                                                        @else
                                                            <a href="{{ $grandHref }}" @if (! empty($grand->opensInNewTab)) target="_blank" rel="noopener" @endif class="block rounded-[8px] px-3 py-2 text-[14px] font-light text-ink transition hover:bg-white">{{ $grand->title }}</a>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @elseif ($useCategoryMega)
                            <ul x-show="sub" x-cloak x-transition.opacity class="mt-1 space-y-0.5 rounded-[10px] bg-gray-50/90 p-1.5">
                                @foreach ($menuCategories as $menuCategory)
                                    @php
                                        $hasNestedCats = $menuCategory->children->isNotEmpty();
                                    @endphp
                                    <li @if ($hasNestedCats) x-data="{ nested: false }" @endif>
                                        <div class="flex min-h-10 items-stretch overflow-hidden rounded-[8px]" @if ($hasNestedCats) x-bind:class="nested ? 'bg-white shadow-sm' : ''" @endif>
                                            <a href="{{ route('products.index', ['category' => $menuCategory->slug]) }}" class="flex min-w-0 flex-1 items-center px-3 py-2 text-[15px] text-ink transition hover:bg-white">{{ $menuCategory->name }}</a>
                                            @if ($hasNestedCats)
                                                <button type="button" class="grid w-10 shrink-0 place-items-center border-l border-black/5 text-muted transition hover:bg-white hover:text-ink" x-on:click.stop="nested = !nested" x-bind:aria-expanded="nested" aria-label="Toggle {{ $menuCategory->name }} submenu">
                                                    <i class="fa-solid fa-chevron-down text-[12px] transition-transform duration-200" x-bind:class="nested ? 'rotate-180 text-brand-600' : ''" aria-hidden="true"></i>
                                                </button>
                                            @endif
                                        </div>
                                        @if ($hasNestedCats)
                                            <ul x-show="nested" x-cloak x-transition.opacity class="mt-0.5 space-y-0.5 pb-1 pl-3">
                                                @foreach ($menuCategory->children as $menuSub)
                                                    <li>
                                                        <a href="{{ route('products.index', ['category' => $menuSub->slug]) }}" class="block rounded-[8px] px-3 py-2 text-[14px] font-light text-ink transition hover:bg-white">{{ $menuSub->name }}</a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>

            <div class="mt-3 space-y-2 border-t border-black/5 pt-3 sm:hidden">
                @if ($customer)
                    <p class="px-1 text-[14px] text-muted">Signed in as {{ $customer->name }}</p>
                    <a href="{{ route('account.show') }}" class="flex h-11 items-center justify-center rounded-[10px] border border-brand-600 bg-brand-50 text-[15px] font-medium text-brand-700 transition hover:bg-brand-600 hover:text-white">My profile</a>
                    <a href="{{ route('account.edit') }}" class="flex h-11 items-center justify-center rounded-[10px] border border-muted bg-white text-[15px] font-medium text-ink transition hover:border-brand-600 hover:text-brand-600">Edit profile</a>
                    <a href="{{ route('account.wishlist') }}" class="flex h-11 items-center justify-center rounded-[10px] border border-muted bg-white text-[15px] font-medium text-ink transition hover:border-brand-600 hover:text-brand-600">Wishlist</a>
                    <a href="{{ route('account.purchases') }}" class="flex h-11 items-center justify-center rounded-[10px] border border-muted bg-white text-[15px] font-medium text-ink transition hover:border-brand-600 hover:text-brand-600">Orders &amp; enquiries</a>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex h-11 w-full items-center justify-center rounded-[10px] border border-muted bg-white text-[15px] font-medium text-ink transition hover:border-brand-600 hover:bg-brand-600 hover:text-white">
                            Logout
                        </button>
                    </form>
                @elseif ($loginEnabled)
                    <a href="{{ url($loginUrl) }}" class="flex h-11 items-center justify-center gap-2 rounded-[10px] border border-muted bg-white text-[15px] font-medium text-ink transition hover:border-brand-600 hover:bg-brand-600 hover:text-white">
                        <i class="fa-regular fa-user" aria-hidden="true"></i>{{ $loginText }}
                    </a>
                @endif
                <a href="{{ url($c['header']['quote_url']) }}" class="flex h-11 items-center justify-center rounded-[10px] bg-brand-600 text-[15px] font-medium text-white transition hover:bg-brand-700">
                    {{ $c['header']['quote_text'] }}
                </a>
            </div>
        </nav>
    </div>
</header>


