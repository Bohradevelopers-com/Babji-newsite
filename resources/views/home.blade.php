@extends('layouts.app')

@section('description', 'Babji Trading LLC, Dubai: holesaws, cutting and grinding wheels, power tool accessories and furniture fittings with trade pricing across the UAE.')

@section('content')
    @php
        $features = [
            ['icon' => 'feature-dubai-base.png', 'title' => 'Dubai Base', 'text' => 'Ras Al Khor Industrial Area'],
            ['icon' => 'feature-warehousing.png', 'title' => 'Trade Warehousing', 'text' => 'Import and storage'],
            ['icon' => 'feature-uae-supply.png', 'title' => 'UAE Supply', 'text' => 'Local distribution'],
            ['icon' => 'feature-export.png', 'title' => 'Export Supply', 'text' => 'Worldwide buyers'],
        ];
        $ticks = [
            ['title' => 'Import and warehousing', 'text' => 'A broad hardware catalogue supported from Dubai.'],
            ['title' => 'Trade pricing', 'text' => 'Clear prices for bulk and repeat orders.'],
            ['title' => 'UAE distribution', 'text' => 'Supply to workshops and sites across the UAE.'],
            ['title' => 'Export supply', 'text' => 'Orders prepared for buyers worldwide.'],
        ];
        // Positions are percentages of the 1520 x 112 dashed path in the Figma frame.
        $steps = [
            ['title' => 'Browse', 'text' => 'Find a product by name, category or SKU.', 'x' => 16.447, 'y' => 5.8, 'below' => true, 'w' => 204],
            ['title' => 'Build a quote', 'text' => 'Add products and quantities to your request.', 'x' => 38.816, 'y' => 15.6, 'below' => false, 'w' => 221],
            ['title' => 'Confirm pricing', 'text' => 'Receive pricing and availability from the team.', 'x' => 61.184, 'y' => 80.8, 'below' => true, 'w' => 252],
            ['title' => 'Arrange supply', 'text' => 'Choose delivery or collection.', 'x' => 83.553, 'y' => 92.4, 'below' => false, 'w' => 159],
        ];
    @endphp

    {{-- Hero --}}
    <section class="relative isolate min-h-[460px] overflow-hidden bg-black lg:min-h-0 lg:aspect-[1920/800]">
        <img src="{{ asset('images/hero.jpg') }}" alt="" class="absolute inset-0 -z-20 h-full w-full object-cover lg:inset-auto lg:left-[-8.802%] lg:top-[-11.875%] lg:h-auto lg:w-[121.615%] lg:max-w-none">
        <div class="absolute inset-0 -z-10 bg-[linear-gradient(90.098deg,#000_17.975%,rgba(12,12,12,0)_80.874%)]"></div>
        <div class="absolute inset-0">
            <div class="container-site flex h-full items-end pb-[48px] lg:pb-[56px]">
                <div class="text-white">
                    <h1 class="text-trim max-w-[403px] text-[32px] font-black leading-[normal] lg:text-[40px]">Holesaws Cutting &amp; Grinding Wheels</h1>
                    <p class="text-trim mt-[24px] max-w-[409px] text-[18px] leading-[normal] lg:mt-[29px] lg:text-[24px]">All types of Holesaws, Cutting Saws &amp; Grinding Wheels</p>
                    <a href="{{ route('products.index', ['q' => 'holesaw']) }}" class="mt-[36px] inline-flex h-[52px] w-[160px] items-center justify-center rounded-[10px] bg-white text-[22px] font-medium leading-[normal] text-[#030302] transition hover:bg-brand-50 lg:mt-[47px] lg:h-[60px] lg:w-[182px] lg:text-[28px]">Shop New</a>
                </div>
            </div>
        </div>
    </section>

    {{-- Feature cards --}}
    <section class="container-site pt-[48px] lg:pt-[79px]">
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4 lg:gap-[40px]">
            @foreach ($features as $feature)
                <div class="flex flex-col items-center rounded-[10px] border border-muted bg-white px-3 pb-6 pt-[28px] text-center lg:h-[206px] lg:pb-0 lg:pt-[40px]">
                    <span class="grid size-[60px] place-items-center rounded-[5px] bg-brand-50">
                        <span class="mask-icon block size-[34px] bg-brand-600" style="-webkit-mask-image: url('{{ asset('images/icons/'.$feature['icon']) }}'); mask-image: url('{{ asset('images/icons/'.$feature['icon']) }}');"></span>
                    </span>
                    <h3 class="mt-[10px] text-[18px] font-bold leading-[normal] lg:text-[25px]">{{ $feature['title'] }}</h3>
                    <p class="text-[14px] font-light leading-[normal] lg:text-[18px]">{{ $feature['text'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Featured products --}}
    <section class="container-site pb-[56px] pt-[64px] lg:pb-[76px] lg:pt-[80px]">
        <x-section-heading eyebrow="Selected products" title="Featured products" subtitle="Product examples below are placeholders. Ask for current availability and trade pricing." />
        <div class="mt-[32px] grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-3 lg:mt-[40px] lg:grid-cols-4 lg:gap-x-[53px] lg:gap-y-[76px]">
            @foreach ($featured as $product)
                <x-product-card :product="$product" :primary="$loop->first" />
            @endforeach
        </div>
    </section>

    {{-- Brands --}}
    <section class="border-y-[5px] border-brand-600 bg-brand-50 py-[56px] lg:py-[75px]">
        <div class="container-site">
            <x-section-heading eyebrow="Partner brands" title="Brands for professional buyers" />
            <div class="mt-[40px] grid grid-cols-2 gap-4 sm:grid-cols-3 lg:mt-[62px] lg:grid-cols-5 lg:gap-[30px]">
                @foreach ($brands as $brand)
                    <a href="{{ route('products.index', ['q' => $brand->name]) }}" title="{{ $brand->name }}"
                        class="grid h-[96px] place-items-center rounded-[8px] bg-white px-4 transition hover:shadow-[3px_3px_20px_0px_#00000033] lg:h-[120px]">
                        @if ($brand->logo)
                            <img src="{{ asset('storage/'.$brand->logo) }}" alt="{{ $brand->name }}" loading="lazy" class="h-[80px] w-full max-w-[188px] object-contain lg:h-[100px] lg:w-[188px]">
                        @else
                            <span class="text-[20px] font-bold">{{ $brand->name }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Supply partner --}}
    <section class="container-site grid items-center gap-10 pt-[64px] lg:grid-cols-[minmax(0,1fr)_minmax(0,800px)] lg:gap-[100px] lg:pt-[80px]">
        <div>
            <x-section-heading :center="false" eyebrow="Built for trade" title="A dependable supply partner for your workshop" class="max-w-[536px]" />
            <p class="mt-[10px] max-w-[487px] text-[16px] font-light leading-[normal] lg:text-[18px]">From sourcing and storage to local distribution and export, Babji supplies hardware for professional buyers.</p>
            <ul class="mt-[32px] grid max-w-[620px] gap-[20px] sm:grid-cols-2 lg:mt-[40px]">
                @foreach ($ticks as $tick)
                    <li class="h-[120px] rounded-[10px] border-l-2 border-brand-600 bg-brand-50/50 pl-[8px] pt-[15px]">
                        <span class="mask-icon block size-[34px] bg-brand-600" style="-webkit-mask-image: url('{{ asset('images/icons/feature-dubai-base.png') }}'); mask-image: url('{{ asset('images/icons/feature-dubai-base.png') }}');"></span>
                        <p class="mt-[13px] text-[20px] leading-[normal]">{{ $tick['title'] }}</p>
                        <p class="mt-[2px] text-[12px] font-extralight leading-[normal]">{{ $tick['text'] }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
        <img src="{{ asset('images/shopfront.jpg') }}" alt="Babji Trading LLC shopfront in Dubai" loading="lazy" class="aspect-[8/7] w-full object-cover">
    </section>

    {{-- Best sellers --}}
    <section class="container-site pb-[56px] pt-[64px] lg:pb-[76px] lg:pt-[80px]">
        <x-section-heading eyebrow="Selected products" title="Best Seller" subtitle="Product examples below are placeholders. Ask for current availability and trade pricing." />
        <div class="mt-[32px] grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-3 lg:mt-[40px] lg:grid-cols-4 lg:gap-x-[53px] lg:gap-y-[76px]">
            @foreach ($bestSellers as $product)
                <x-product-card :product="$product" :primary="$loop->first" />
            @endforeach
        </div>
    </section>

    {{-- How ordering works --}}
    <section class="bg-brand-600 py-[56px] text-white lg:py-[80px]">
        <div class="container-site">
            <x-section-heading :light="true" eyebrow="Ordering" title="How ordering works" />

            {{-- Desktop: numbered steps sitting on the dashed path from the design --}}
            <div class="relative mb-[109px] mt-[151px] hidden lg:block">
                <img src="{{ asset('images/ordering-path.svg') }}" alt="" class="block h-auto w-full">
                @foreach ($steps as $step)
                    <div class="absolute -translate-x-1/2 -translate-y-1/2" style="left: {{ $step['x'] }}%; top: {{ $step['y'] }}%;">
                        <div class="relative grid place-items-center">
                            <img src="{{ asset('images/ordering-step.svg') }}" alt="">
                            <span class="absolute inset-0 grid place-items-center text-[28px] font-medium leading-[normal] text-ink">{{ sprintf('%02d', $loop->iteration) }}</span>
                        </div>
                        <div class="absolute left-1/2 -translate-x-1/2 text-center {{ $step['below'] ? 'top-full mt-[21px]' : 'bottom-full mb-[20px]' }}" style="width: {{ $step['w'] }}px;">
                            <h3 class="whitespace-nowrap text-[25px] leading-[normal]">{{ $step['title'] }}</h3>
                            <p class="text-[18px] font-light leading-[normal]">{{ $step['text'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Mobile and tablet: vertical list --}}
            <ol class="mt-10 space-y-6 lg:hidden">
                @foreach ($steps as $step)
                    <li class="flex items-center gap-4">
                        <span class="relative grid shrink-0 place-items-center">
                            <img src="{{ asset('images/ordering-step.svg') }}" alt="">
                            <span class="absolute inset-0 grid place-items-center text-[24px] font-medium text-ink">{{ sprintf('%02d', $loop->iteration) }}</span>
                        </span>
                        <div>
                            <h3 class="text-[20px] leading-[normal]">{{ $step['title'] }}</h3>
                            <p class="text-[16px] font-light leading-[normal]">{{ $step['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Testimonials (placeholder quotes, see HomeController) --}}
    <section class="container-site pb-[56px] pt-[64px] lg:pb-[73px] lg:pt-[80px]">
        <x-section-heading eyebrow="Trade relationships" title="Testimonials" />
        <div class="mt-[32px] grid gap-6 md:grid-cols-2 lg:mt-[40px] lg:grid-cols-3 lg:gap-[40px]">
            @foreach ($testimonials as $t)
                <figure class="flex min-h-[260px] flex-col rounded-[20px] bg-brand-50 p-[20px] lg:h-[300px] lg:pt-[40px] {{ $loop->index === 1 ? 'border-t-[3px] border-brand-600' : '' }}">
                    <blockquote class="leading-[normal] {{ $loop->index === 1 ? 'text-[19px] lg:text-[24px]' : 'text-[17px] font-light lg:text-[22px]' }}">{{ $t['quote'] }}</blockquote>
                    <figcaption class="mt-auto flex items-center gap-[10px] pt-6">
                        <img src="{{ asset($t['avatar']) }}" alt="" class="size-[60px] shrink-0 rounded-full">
                        <div class="min-w-0 flex-1">
                            <p class="text-[18px] font-medium leading-[normal] lg:text-[20px]">{{ $t['name'] }}</p>
                            <p class="text-[15px] font-light leading-[normal] lg:text-[18px]">{{ $t['role'] }}</p>
                        </div>
                        <div class="flex shrink-0 self-end lg:mb-[6px]" aria-label="5 out of 5 stars">
                            @for ($i = 0; $i < 5; $i++)
                                <span class="block size-[18px] pl-[1.7px] pt-[1.3px] lg:size-[30px] lg:pl-[2.81px] lg:pt-[2.24px] {{ $i ? 'ml-[2px] lg:ml-[5px]' : '' }}"><img src="{{ asset('images/icons/star.svg') }}" alt="" class="w-[14.6px] lg:w-auto"></span>
                            @endfor
                        </div>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </section>

    {{-- Newsletter (the footer continues on the same dark band) --}}
    <section id="newsletter" class="bg-brand-900 pt-[56px] text-white lg:pt-[87px]">
        <div class="container-site grid items-end gap-8 lg:grid-cols-[minmax(0,668px)_1fr]">
            <div>
                <p class="text-[18px] leading-[normal] lg:text-[25px]">Weekly Newsletter</p>
                <h2 class="text-[30px] font-bold leading-[normal] lg:text-[50px]">Get new stock, offers and price updates every week.</h2>
            </div>
            <div>
                <form action="{{ route('newsletter.subscribe') }}" method="post" class="flex flex-col gap-[10px] sm:flex-row lg:justify-end">
                    @csrf
                    <label for="newsletter-email" class="sr-only">Email address</label>
                    <input id="newsletter-email" name="email" type="email" required value="{{ old('email') }}" placeholder="work email address"
                        class="h-[52px] w-full rounded-[10px] bg-white pl-[10px] pr-3 text-[18px] font-extralight text-ink placeholder:text-muted focus:outline-none focus:ring-4 focus:ring-brand-600/40 sm:flex-1 lg:h-[60px] lg:max-w-[550px] lg:text-[24px]">
                    <button type="submit" class="h-[52px] shrink-0 rounded-[10px] bg-brand-50 text-[22px] leading-[normal] text-brand-900 transition hover:bg-white sm:w-[192px] lg:h-[60px] lg:text-[28px]">Subscribe</button>
                </form>
                @if (session('newsletter_status'))
                    <p class="mt-3 text-[16px] text-brand-50 lg:text-right">{{ session('newsletter_status') }}</p>
                @endif
                @error('email')
                    <p class="mt-3 text-[16px] text-red-300 lg:text-right">{{ $message }}</p>
                @enderror
            </div>
        </div>
        <img src="{{ asset('images/divider-green.svg') }}" alt="" class="mt-[40px] block h-[1.5px] w-full">
    </section>
@endsection
