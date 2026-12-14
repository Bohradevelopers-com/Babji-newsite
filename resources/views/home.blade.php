@extends('layouts.app')

@section('description', 'Babji Trading LLC, Dubai: holesaws, cutting and grinding wheels, power tool accessories and furniture fittings with trade pricing across the UAE.')

@section('content')
    @php
        $heroImage = file_exists(public_path('images/hero.jpg')) ? asset('images/hero.jpg') : null;
        $shopfront = file_exists(public_path('images/shopfront.jpg')) ? asset('images/shopfront.jpg') : null;
        $features = [
            ['icon' => 'store', 'title' => 'Outlet Soon', 'text' => 'A walk-in trade outlet in Dubai is on the way'],
            ['icon' => 'box', 'title' => 'Trade Warehousing', 'text' => 'Stock held in our Ras Al Khor warehouse'],
            ['icon' => 'truck', 'title' => 'UAE Supply', 'text' => 'Supply to workshops and sites across the UAE'],
            ['icon' => 'globe', 'title' => 'Export Supply', 'text' => 'Bulk orders packed and prepared for export'],
        ];
        $steps = [
            ['title' => 'Browse', 'text' => 'Search 3,000+ products by name or SKU'],
            ['title' => 'Build a quote', 'text' => 'Add the items and quantities you need'],
            ['title' => 'Confirm pricing', 'text' => 'We reply with trade prices and stock'],
            ['title' => 'Arrange supply', 'text' => 'Collect from us or arrange delivery'],
        ];
        $ticks = ['Import and warehousing', 'Trade pricing on bulk orders', 'Supply across the UAE', 'Genuine branded products'];
    @endphp

    {{-- Hero --}}
    <section class="relative isolate overflow-hidden bg-gray-950">
        @if ($heroImage)
            <img src="{{ $heroImage }}" alt="" class="absolute inset-0 -z-20 h-full w-full object-cover">
        @else
            {{-- Placeholder hero: save the sparks photo as public/images/hero.jpg to replace this. --}}
            <div class="absolute inset-0 -z-20 bg-[radial-gradient(circle_at_74%_52%,rgba(251,146,60,0.55),transparent_28%),radial-gradient(circle_at_70%_50%,rgba(250,204,21,0.25),transparent_45%),linear-gradient(120deg,#070b09_0%,#161a18_55%,#2b1a0c_100%)]"></div>
            <svg class="absolute right-[6%] top-1/2 -z-20 hidden h-[380px] w-[380px] -translate-y-1/2 lg:block" viewBox="0 0 200 200" aria-hidden="true">
                <circle cx="100" cy="100" r="78" fill="none" stroke="#4b5563" stroke-width="14" opacity=".55"/>
                <circle cx="100" cy="100" r="20" fill="#374151" opacity=".7"/>
                <g stroke="#fdba74" stroke-linecap="round" opacity=".85">
                    <path d="M30 150 L2 178" stroke-width="2"/><path d="M38 160 L18 196" stroke-width="1.5"/><path d="M24 140 L0 152" stroke-width="1.5"/>
                    <path d="M44 168 L36 199" stroke-width="1"/><path d="M20 128 L4 132" stroke-width="1"/><path d="M34 156 L8 190" stroke-width="1"/>
                </g>
            </svg>
        @endif
        <div class="absolute inset-0 -z-10 bg-linear-to-r from-black/80 via-black/50 to-black/10"></div>
        <div class="mx-auto flex min-h-[360px] max-w-[1200px] items-center px-4 py-16 md:min-h-[450px]">
            <div class="max-w-xl text-white">
                <h1 class="text-4xl font-extrabold leading-tight tracking-tight sm:text-5xl">Holesaws Cutting &amp; Grinding Wheels</h1>
                <p class="mt-4 text-base text-white/80">All types of Holesaws, Cutting Saws &amp; Grinding Wheels</p>
                <a href="{{ route('products.index', ['q' => 'holesaw']) }}" class="mt-8 inline-flex h-11 items-center rounded-md bg-white px-6 text-sm font-semibold text-gray-900 shadow hover:bg-brand-50">Shop Now</a>
            </div>
        </div>
    </section>

    {{-- Feature cards --}}
    <section class="mx-auto max-w-[1200px] px-4 py-10">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($features as $feature)
                <div class="flex items-start gap-4 rounded-xl border border-gray-200 bg-white p-5">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-lg bg-brand-50 text-brand-600">
                        @switch($feature['icon'])
                            @case('store') <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.35m-16.5 11.65V9.35m0 0a3 3 0 0 0 3.75-.62 3 3 0 0 0 4.5 0 3 3 0 0 0 4.5 0 3 3 0 0 0 3.75.62m-16.5 0a3 3 0 0 1-.62-4.72l1.19-1.19A1.5 1.5 0 0 1 5.65 3h12.7a1.5 1.5 0 0 1 1.06.44l1.19 1.19a3 3 0 0 1-.62 4.72M6.75 18h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .41.34.75.75.75Z"/></svg> @break
                            @case('box') <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.63 10.63a2.25 2.25 0 0 1-2.24 2.12H6.62a2.25 2.25 0 0 1-2.24-2.12L3.75 7.5M10 11.25h4M3.38 7.5h17.25c.62 0 1.12-.5 1.12-1.13v-1.5c0-.62-.5-1.12-1.12-1.12H3.38c-.63 0-1.13.5-1.13 1.12v1.5c0 .63.5 1.13 1.13 1.13Z"/></svg> @break
                            @case('truck') <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.38a1.13 1.13 0 0 1-1.13-1.13V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.13c.62 0 1.13-.5 1.12-1.12a17.9 17.9 0 0 0-3.21-9.62 2.3 2.3 0 0 0-1.8-.99H14.25M16.5 18.75h-2.25m0-11.18V6.11c0-.57-.42-1.05-.98-1.1a48.4 48.4 0 0 0-10.04 0 1.1 1.1 0 0 0-.98 1.1v8.14m12 0h-12"/></svg> @break
                            @default <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 0 0 8.72-6.75M12 21a9 9 0 0 1-8.72-6.75M12 21c2.49 0 4.5-4.03 4.5-9S14.49 3 12 3m0 18c-2.49 0-4.5-4.03-4.5-9S9.51 3 12 3m0 0a9 9 0 0 1 7.84 4.58M12 3a9 9 0 0 0-7.84 4.58m15.68 0A11.95 11.95 0 0 1 12 10.5c-2.99 0-5.74-1.1-7.84-2.92m15.68 0A9 9 0 0 1 21 12c0 .78-.1 1.53-.28 2.25m0 0A17.92 17.92 0 0 1 12 16.5a17.92 17.92 0 0 1-8.72-2.25m0 0A9 9 0 0 1 3 12c0-1.6.42-3.11 1.16-4.42"/></svg>
                        @endswitch
                    </span>
                    <div>
                        <h3 class="font-bold text-gray-900">{{ $feature['title'] }}</h3>
                        <p class="mt-0.5 text-xs leading-relaxed text-gray-500">{{ $feature['text'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Featured products --}}
    <section class="mx-auto max-w-[1200px] px-4 py-14">
        <x-section-heading eyebrow="Selected products" title="Featured products" subtitle="Trade favourites from our Dubai warehouse, ready to quote and supply." />
        <div class="mt-10 grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 md:grid-cols-3 lg:grid-cols-4">
            @foreach ($featured as $product)
                <x-product-card :product="$product" :primary="$loop->first" />
            @endforeach
        </div>
    </section>

    {{-- Brands --}}
    <section class="bg-brand-50 py-16">
        <div class="mx-auto max-w-[1200px] px-4">
            <x-section-heading eyebrow="Partner brands" title="Brands for professional buyers" />
            <div class="mt-10 flex flex-wrap justify-center gap-4">
                @foreach ($brands as $brand)
                    <a href="{{ route('products.index', ['q' => $brand->name]) }}" title="{{ $brand->name }}"
                        class="grid h-24 w-[calc(50%-0.5rem)] place-items-center rounded-xl bg-white p-4 shadow-sm transition hover:shadow-md sm:w-40 lg:w-[176px]">
                        @if ($brand->logo)
                            <img src="{{ asset('storage/'.$brand->logo) }}" alt="{{ $brand->name }}" loading="lazy" class="max-h-14 w-auto max-w-full object-contain">
                        @else
                            <span class="font-bold text-gray-700">{{ $brand->name }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Supply partner --}}
    <section class="mx-auto grid max-w-[1200px] items-center gap-12 px-4 py-20 lg:grid-cols-2">
        <div>
            <x-section-heading :center="false" eyebrow="Built for trade" title="A dependable supply partner for your workshop" />
            <p class="mt-5 leading-relaxed text-gray-500">From holesaws and cutting discs to hinges, runners and handles, Babji Trading LLC keeps the hardware and furniture fittings that joiners, fit-out contractors and workshops rely on, with clear trade pricing and stock you can count on.</p>
            <ul class="mt-8 grid gap-3 sm:grid-cols-2">
                @foreach ($ticks as $tick)
                    <li class="flex items-center gap-3 rounded-lg bg-brand-50 px-4 py-3 text-sm font-medium text-gray-800">
                        <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-brand-600 text-white"><svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg></span>
                        {{ $tick }}
                    </li>
                @endforeach
            </ul>
        </div>
        <div>
            @if ($shopfront)
                <img src="{{ $shopfront }}" alt="Babji Trading shopfront in Dubai" loading="lazy" class="aspect-[4/3] w-full rounded-2xl object-cover">
            @else
                {{-- Placeholder: save the shopfront photo as public/images/shopfront.jpg to replace this. --}}
                <div class="flex aspect-[4/3] w-full flex-col items-center justify-center gap-3 rounded-2xl bg-linear-to-br from-gray-100 to-gray-200 text-gray-400">
                    <svg class="h-14 w-14" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.35m-16.5 11.65V9.35m0 0a3 3 0 0 0 3.75-.62 3 3 0 0 0 4.5 0 3 3 0 0 0 4.5 0 3 3 0 0 0 3.75.62m-16.5 0a3 3 0 0 1-.62-4.72l1.19-1.19A1.5 1.5 0 0 1 5.65 3h12.7a1.5 1.5 0 0 1 1.06.44l1.19 1.19a3 3 0 0 1-.62 4.72M6.75 18h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .41.34.75.75.75Z"/></svg>
                    <span class="text-sm font-medium">Shopfront photo coming soon</span>
                </div>
            @endif
        </div>
    </section>

    {{-- Best sellers --}}
    <section class="mx-auto max-w-[1200px] px-4 pb-20">
        <x-section-heading eyebrow="Selected products" title="Best Seller" subtitle="Well-stocked lines that trade buyers order again and again." />
        <div class="mt-10 grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 md:grid-cols-3 lg:grid-cols-4">
            @foreach ($bestSellers as $product)
                <x-product-card :product="$product" :primary="$loop->first" />
            @endforeach
        </div>
    </section>

    {{-- How ordering works --}}
    <section class="bg-brand-600 py-16 text-white">
        <div class="mx-auto max-w-[1200px] px-4">
            <x-section-heading :light="true" eyebrow="Simple process" title="How ordering works" />

            {{-- Desktop: numbered circles on a dashed line, captions alternating above and below --}}
            <div class="relative mt-12 hidden grid-cols-4 lg:grid">
                <div class="absolute inset-x-[12.5%] top-[128px] border-t-2 border-dashed border-white/50"></div>
                @foreach ($steps as $step)
                    <div class="relative grid grid-rows-[96px_64px_96px] justify-items-center text-center">
                        <div class="flex flex-col justify-end pb-4 {{ $loop->odd ? '' : 'invisible' }}">
                            <h3 class="font-bold">{{ $step['title'] }}</h3>
                            <p class="mt-1 text-xs text-white/75">{{ $step['text'] }}</p>
                        </div>
                        <span class="grid h-16 w-16 place-items-center rounded-full bg-white text-lg font-extrabold text-brand-600 ring-8 ring-white/20">{{ sprintf('%02d', $loop->iteration) }}</span>
                        <div class="pt-4 {{ $loop->even ? '' : 'invisible' }}">
                            <h3 class="font-bold">{{ $step['title'] }}</h3>
                            <p class="mt-1 text-xs text-white/75">{{ $step['text'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Mobile and tablet: vertical list --}}
            <ol class="mt-10 space-y-6 lg:hidden">
                @foreach ($steps as $step)
                    <li class="flex items-center gap-4">
                        <span class="grid h-14 w-14 shrink-0 place-items-center rounded-full bg-white font-extrabold text-brand-600 ring-4 ring-white/20">{{ sprintf('%02d', $loop->iteration) }}</span>
                        <div>
                            <h3 class="font-bold">{{ $step['title'] }}</h3>
                            <p class="text-sm text-white/75">{{ $step['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Testimonials (placeholder quotes, see HomeController) --}}
    <section class="mx-auto max-w-[1200px] px-4 py-20">
        <x-section-heading eyebrow="Trade relationships" title="Testimonials" />
        <div class="mt-10 grid gap-6 md:grid-cols-3">
            @foreach ($testimonials as $t)
                <figure class="flex flex-col rounded-2xl bg-brand-50 p-6">
                    <blockquote class="flex-1 text-sm leading-relaxed text-gray-600">&ldquo;{{ $t['quote'] }}&rdquo;</blockquote>
                    <figcaption class="mt-6 flex items-center gap-3">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-brand-600 text-sm font-bold text-white">{{ collect(explode(' ', $t['name']))->map(fn ($w) => mb_substr($w, 0, 1))->join('') }}</span>
                        <div class="flex-1">
                            <p class="font-semibold text-gray-900">{{ $t['name'] }}</p>
                            <p class="text-xs text-gray-500">{{ $t['role'] }}</p>
                        </div>
                        <div class="flex" aria-label="5 out of 5 stars">@for ($i = 0; $i < 5; $i++)<svg class="h-4 w-4 text-yellow-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.87 2.6a.97.97 0 0 0-1.74 0L7.2 6.5l-4.3.63a.97.97 0 0 0-.54 1.66l3.11 3.03-.73 4.28a.97.97 0 0 0 1.41 1.02L10 15.1l3.85 2.02a.97.97 0 0 0 1.41-1.02l-.73-4.28 3.11-3.03a.97.97 0 0 0-.54-1.66l-4.3-.63-1.93-3.9Z"/></svg>@endfor</div>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </section>

    {{-- Newsletter --}}
    <section id="newsletter" class="bg-brand-900 py-14">
        <div class="mx-auto grid max-w-[1200px] items-center gap-8 px-4 lg:grid-cols-2">
            <div>
                <p class="text-sm font-semibold text-brand-200">Weekly Newsletter</p>
                <h2 class="mt-2 text-2xl font-extrabold leading-tight text-white sm:text-3xl">Get new stock, offers and price updates every week.</h2>
            </div>
            <div>
                <form action="{{ route('newsletter.subscribe') }}" method="post" class="flex flex-col gap-3 sm:flex-row">
                    @csrf
                    <label for="newsletter-email" class="sr-only">Email address</label>
                    <input id="newsletter-email" name="email" type="email" required value="{{ old('email') }}" placeholder="Enter your email address"
                        class="h-12 flex-1 rounded-md border border-white/10 bg-white px-4 text-sm text-gray-800 placeholder:text-gray-400 focus:outline-none focus:ring-4 focus:ring-brand-500/40">
                    <button type="submit" class="h-12 rounded-md bg-brand-600 px-7 text-sm font-semibold text-white hover:bg-brand-500">Subscribe</button>
                </form>
                @if (session('newsletter_status'))
                    <p class="mt-3 text-sm text-brand-200">{{ session('newsletter_status') }}</p>
                @endif
                @error('email')
                    <p class="mt-3 text-sm text-red-300">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </section>
@endsection
