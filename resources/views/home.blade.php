@extends('layouts.app')
@use('App\Support\HomepageContent')

@section('description', 'Babji Trading LLC, Dubai: holesaws, cutting and grinding wheels, power tool accessories and furniture fittings with trade pricing across the UAE.')

@section('content')
    @php
        $c = HomepageContent::get();
        // Step geometry is fixed by the design: percentages of the 1520 x 112 dashed path in Figma.
        $stepGeometry = [
            ['x' => 16.447, 'y' => 5.82, 'below' => true, 'w' => 204],
            ['x' => 38.816, 'y' => 15.66, 'below' => false, 'w' => 221],
            ['x' => 61.184, 'y' => 80.97, 'below' => true, 'w' => 252],
            ['x' => 83.553, 'y' => 92.6, 'below' => false, 'w' => 159],
        ];
        // Fallbacks when a Font Awesome class is missing or still an old image path.
        $featureFallbacks = ['fa-solid fa-map-location-dot', 'fa-solid fa-warehouse', 'fa-solid fa-truck', 'fa-solid fa-earth-americas'];
    @endphp

    {{-- Hero --}}
    @php
        $sliderOn = (bool) ($c['hero']['slider_enabled'] ?? false);
        $slides = $sliderOn ? HomepageContent::heroSlides($c['hero']) : [];
    @endphp
    @if (! $sliderOn)
    <section data-m="hero" class="relative isolate min-h-[460px] overflow-hidden bg-black lg:min-h-0 lg:aspect-[1920/800]">
        <img src="{{ HomepageContent::url($c['hero']['image']) }}" alt="" class="absolute inset-0 -z-20 h-full w-full object-cover lg:inset-auto lg:left-[-8.802%] lg:top-[-11.875%] lg:h-auto lg:w-[121.615%] lg:max-w-none">
        <div class="absolute inset-0 -z-10 bg-[linear-gradient(90.098deg,#000_17.975%,rgba(12,12,12,0)_80.874%)]"></div>
        <div class="absolute inset-0">
            <div class="container-site flex h-full items-end pb-[48px] lg:pb-[56px]">
                <div class="text-white">
                    <h1 data-m="hero-title" class="text-trim max-w-[403px] text-[32px] font-black leading-[normal] lg:text-[40px]">{{ $c['hero']['title'] }}</h1>
                    <p data-m="hero-sub" class="text-trim mt-[24px] max-w-[409px] text-[18px] leading-[normal] lg:-ml-[2px] lg:mt-[29px] lg:text-[24px]">{{ $c['hero']['subtitle'] }}</p>
                    <a data-m="hero-btn" href="{{ url($c['hero']['button_url']) }}" class="mt-[36px] inline-flex h-[52px] w-[160px] items-center justify-center rounded-[10px] bg-white text-[22px] font-medium leading-[normal] text-[#030302] transition hover:bg-brand-50 lg:ml-px lg:mt-[47px] lg:h-[60px] lg:w-[182px] lg:text-[28px] lg:leading-[36px]">{{ $c['hero']['button_text'] }}</a>
                </div>
            </div>
        </div>
    </section>
    @else
    {{-- Hero slider (admin: Homepage > Hero & features > Enable slider). Same layout and size as the single hero. --}}
    <section data-m="hero" data-hero-slider aria-roledescription="carousel" aria-label="Highlights"
        class="relative isolate min-h-[460px] overflow-hidden bg-black lg:min-h-0 lg:aspect-[1920/800]"
        x-data="{
            active: 0,
            count: {{ count($slides) }},
            timer: null,
            paused: false,
            startX: null,
            reduced: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
            go(i) { this.active = (i + this.count) % this.count; },
            next() { this.go(this.active + 1); },
            prev() { this.go(this.active - 1); },
            play() { if (this.count < 2 || this.reduced || this.timer) return; this.timer = setInterval(() => { if (! this.paused && ! document.hidden) this.next(); }, 5000); },
            stop() { clearInterval(this.timer); this.timer = null; },
            touchStart(e) { this.startX = e.changedTouches[0].clientX; },
            touchEnd(e) { if (this.startX === null) return; const dx = e.changedTouches[0].clientX - this.startX; this.startX = null; if (Math.abs(dx) > 40) dx < 0 ? this.next() : this.prev(); },
        }"
        x-init="play()"
        x-on:mouseenter="paused = true" x-on:mouseleave="paused = false"
        x-on:focusin="paused = true" x-on:focusout="paused = false"
        x-on:touchstart.passive="touchStart($event)" x-on:touchend.passive="touchEnd($event)"
        x-on:keydown.left.prevent="prev()" x-on:keydown.right.prevent="next()">
        @foreach ($slides as $slide)
            <div data-hero-slide="{{ $loop->index }}" role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} of {{ count($slides) }}"
                class="absolute inset-0 transition-opacity duration-700 ease-in-out motion-reduce:transition-none {{ $loop->first ? '' : 'opacity-0' }}"
                x-bind:class="active === {{ $loop->index }} ? 'opacity-100' : 'opacity-0 pointer-events-none'"
                x-bind:aria-hidden="active === {{ $loop->index }} ? 'false' : 'true'"
                x-bind:inert="active !== {{ $loop->index }}">
                <img src="{{ HomepageContent::url($slide['image']) }}" alt="" @if (! $loop->first) loading="lazy" @endif class="absolute inset-0 -z-20 h-full w-full object-cover lg:inset-auto lg:left-[-8.802%] lg:top-[-11.875%] lg:h-auto lg:w-[121.615%] lg:max-w-none">
                <div class="absolute inset-0 -z-10 bg-[linear-gradient(90.098deg,#000_17.975%,rgba(12,12,12,0)_80.874%)]"></div>
                <div class="absolute inset-0">
                    <div class="container-site flex h-full items-end pb-[48px] lg:pb-[56px]">
                        <div class="text-white">
                            @if (trim((string) $slide['eyebrow']) !== '')
                                <p class="mb-[12px] text-[16px] font-medium uppercase tracking-[0.08em] text-brand-500 lg:mb-[16px] lg:text-[20px]">{{ $slide['eyebrow'] }}</p>
                            @endif
                            <{{ $loop->first ? 'h1' : 'h2' }} @if ($loop->first) data-m="hero-title" @endif class="text-trim max-w-[403px] text-[32px] font-black leading-[normal] lg:text-[40px]">{{ $slide['title'] }}</{{ $loop->first ? 'h1' : 'h2' }}>
                            <p @if ($loop->first) data-m="hero-sub" @endif class="text-trim mt-[24px] max-w-[409px] text-[18px] leading-[normal] lg:-ml-[2px] lg:mt-[29px] lg:text-[24px]">{{ $slide['subtitle'] }}</p>
                            @if (trim((string) $slide['button_text']) !== '')
                                <a @if ($loop->first) data-m="hero-btn" @endif href="{{ url($slide['button_url'] ?: '/') }}" class="mt-[36px] inline-flex h-[52px] w-[160px] items-center justify-center rounded-[10px] bg-white text-[22px] font-medium leading-[normal] text-[#030302] transition hover:bg-brand-50 lg:ml-px lg:mt-[47px] lg:h-[60px] lg:w-[182px] lg:text-[28px] lg:leading-[36px]">{{ $slide['button_text'] }}</a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

        @if (count($slides) > 1)
            <button type="button" x-on:click="prev()" aria-label="Previous slide" class="absolute left-[10px] top-1/2 z-10 grid size-[40px] -translate-y-1/2 place-items-center rounded-full bg-white/15 text-white backdrop-blur-sm transition hover:bg-white/30 focus-visible:outline-2 focus-visible:outline-white lg:left-[40px] lg:size-[52px]">
                <i class="fa-solid fa-chevron-left text-[18px] lg:text-[22px]" aria-hidden="true"></i>
            </button>
            <button type="button" x-on:click="next()" aria-label="Next slide" class="absolute right-[10px] top-1/2 z-10 grid size-[40px] -translate-y-1/2 place-items-center rounded-full bg-white/15 text-white backdrop-blur-sm transition hover:bg-white/30 focus-visible:outline-2 focus-visible:outline-white lg:right-[40px] lg:size-[52px]">
                <i class="fa-solid fa-chevron-right text-[18px] lg:text-[22px]" aria-hidden="true"></i>
            </button>
            <div class="absolute inset-x-0 bottom-[16px] z-10 flex justify-center gap-[10px] lg:bottom-[24px]" role="tablist" aria-label="Choose slide">
                @foreach ($slides as $slide)
                    <button type="button" x-on:click="go({{ $loop->index }})" aria-label="Go to slide {{ $loop->iteration }}"
                        class="h-[10px] rounded-full bg-white/50 transition-all duration-300 hover:bg-white/80 {{ $loop->first ? 'w-[28px] bg-white' : 'w-[10px]' }}"
                        x-bind:class="active === {{ $loop->index }} ? 'w-[28px] !bg-white' : 'w-[10px]'"
                        x-bind:aria-current="active === {{ $loop->index }} ? 'true' : 'false'"></button>
                @endforeach
            </div>
        @endif
    </section>
    @endif

    {{-- Feature cards --}}
    <section class="container-site pt-[48px] lg:pt-[79px]">
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4 lg:gap-[40px]">
            @foreach ($c['features'] as $feature)
                <div data-m="feat-{{ $loop->index }}" class="flex flex-col items-center rounded-[10px] border border-muted bg-white px-3 pb-6 pt-[28px] text-center lg:h-[206px] lg:pb-0 lg:pt-[39px]">
                    <span data-m="feat-icon-{{ $loop->index }}" class="grid size-[60px] place-items-center rounded-[5px] bg-brand-50">
                        <span class="icon-soft block size-[34px] text-[30px] text-brand-600"><x-fa-icon :icon="$feature['icon'] ?? null" :fallback="$featureFallbacks[$loop->index] ?? 'fa-solid fa-circle-check'" /></span>
                    </span>
                    <h3 class="mt-[10px] text-[18px] leading-[normal] lg:text-[25px] {{ ($feature['bold'] ?? true) ? 'font-bold' : 'font-medium' }} lg:leading-[33px]"><span data-m="feat-title-{{ $loop->index }}" data-mt>{{ $feature['title'] }}</span></h3>
                    <p class="text-[14px] font-light leading-[normal] lg:text-[18px] lg:leading-[23px]"><span data-m="feat-cap-{{ $loop->index }}" data-mt>{{ $feature['caption'] }}</span></p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Featured products --}}
    <section class="container-site pb-[56px] pt-[64px] lg:pb-[76px] lg:pt-[80px]">
        <x-section-heading m="featured" :eyebrow="$c['featured']['eyebrow']" :title="$c['featured']['heading']" :subtitle="$c['featured']['subtitle']" />
        <div class="mt-[32px] grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-3 lg:mt-[40px] lg:grid-cols-4 lg:gap-x-[53px] lg:gap-y-[76px]">
            @foreach ($featured as $product)
                <x-product-card :product="$product" :primary="$loop->first" :m="'fp-'.$loop->index" />
            @endforeach
        </div>
    </section>

    {{-- Brands --}}
    <section data-m="brands-band" class="border-y-[5px] border-brand-600 bg-brand-50 py-[56px] lg:py-[75px]">
        <div class="container-site">
            <x-section-heading m="brands" :eyebrow="$c['brands']['eyebrow']" :title="$c['brands']['heading']" />
            <div class="mt-[40px] grid grid-cols-2 gap-4 sm:grid-cols-3 lg:mt-[62px] lg:grid-cols-5 lg:gap-[30px]">
                @foreach ($brands as $brand)
                    {{-- The design gives the first tile a drop shadow. --}}
                    <a data-m="brand-{{ $loop->index }}" href="{{ route('products.index', ['brand' => $brand->slug]) }}" title="{{ $brand->name }}"
                        class="grid h-[96px] place-items-center rounded-[8px] bg-white px-4 transition lg:h-[120px] {{ $loop->first ? 'shadow-[3px_3px_20px_0px_#00000033]' : 'hover:shadow-[3px_3px_20px_0px_#00000033]' }}">
                        @if ($brand->logo)
                            <img src="{{ asset('storage/'.$brand->logo) }}" alt="{{ $brand->name }}" loading="lazy" class="h-[80px] w-full max-w-[188px] object-contain lg:h-[100px] lg:w-[188px]">
                        @else
                            <span class="text-[20px] font-bold leading-[26px]">{{ $brand->name }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Supply partner --}}
    <section class="container-site grid items-center gap-10 pt-[64px] lg:grid-cols-[minmax(0,1fr)_minmax(0,800px)] lg:gap-[100px] lg:pt-[80px]">
        <div>
            <x-section-heading m="supply" :center="false" :eyebrow="$c['supply']['eyebrow']" :title="$c['supply']['heading']" class="max-w-[536px]" />
            <p class="mt-[10px] max-w-[487px] text-[16px] font-light leading-[normal] lg:text-[18px] lg:leading-[23px]"><span data-m="supply-text" data-mt>{{ $c['supply']['text'] }}</span></p>
            <ul class="mt-[32px] grid max-w-[620px] gap-[20px] sm:grid-cols-2 lg:mt-[40px]">
                @foreach ($c['supply']['tiles'] as $tile)
                    <li data-m="tile-{{ $loop->index }}" class="h-[120px] rounded-[10px] border-l-2 border-brand-600 bg-brand-50/50 pl-[8px] pt-[15px]">
                        <span class="icon-soft block size-[34px] text-[30px] text-brand-600"><x-fa-icon :icon="$tile['icon'] ?? null" fallback="fa-solid fa-map-location-dot" /></span>
                        <p class="mt-[10px] text-[20px] leading-[26px]"><span data-m="tile-title-{{ $loop->index }}" data-mt>{{ $tile['title'] }}</span></p>
                        <p class="mt-[5px] text-[12px] font-extralight leading-[16px]"><span data-m="tile-cap-{{ $loop->index }}" data-mt>{{ $tile['caption'] }}</span></p>
                    </li>
                @endforeach
            </ul>
        </div>
        <img data-m="shopfront" src="{{ HomepageContent::url($c['supply']['image']) }}" alt="Babji Trading LLC shopfront in Dubai" loading="lazy" class="aspect-[8/7] w-full object-cover">
    </section>

    {{-- Best sellers --}}
    <section class="container-site pb-[56px] pt-[64px] lg:pb-[76px] lg:pt-[80px]">
        <x-section-heading m="best" :eyebrow="$c['bestseller']['eyebrow']" :title="$c['bestseller']['heading']" :subtitle="$c['bestseller']['subtitle']" />
        <div class="mt-[32px] grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-3 lg:mt-[40px] lg:grid-cols-4 lg:gap-x-[53px] lg:gap-y-[76px]">
            @foreach ($bestSellers as $product)
                <x-product-card :product="$product" :primary="$loop->first" :m="'bs-'.$loop->index" />
            @endforeach
        </div>
    </section>

    {{-- How ordering works --}}
    <section data-m="order-band" class="bg-brand-600 py-[56px] text-white lg:py-[80px]">
        <div class="container-site">
            {{-- Figma places this eyebrow 3px left of centre. --}}
            <x-section-heading m="order" eyebrow-class="lg:-ml-[6px]" :light="true" :eyebrow="$c['ordering']['eyebrow']" :title="$c['ordering']['heading']" />

            {{-- Desktop: numbered steps sitting on the dashed path from the design --}}
            <div data-m="order-path" class="relative mb-[108px] mt-[151px] hidden lg:block">
                <img src="{{ asset('images/ordering-path.svg') }}" alt="" class="block h-auto w-full">
                @foreach (array_slice($c['ordering']['steps'], 0, 4) as $step)
                    @php($g = $stepGeometry[$loop->index])
                    <div class="absolute -translate-x-1/2 -translate-y-1/2" style="left: {{ $g['x'] }}%; top: {{ $g['y'] }}%;">
                        <div data-m="step-{{ $loop->index }}" class="relative grid place-items-center">
                            <img src="{{ asset('images/ordering-step.svg') }}" alt="">
                            <span class="absolute inset-0 grid place-items-center text-[28px] font-medium leading-[36px] text-ink">{{ sprintf('%02d', $loop->iteration) }}</span>
                        </div>
                        <div class="absolute left-1/2 -translate-x-1/2 text-center {{ $g['below'] ? 'top-full mt-[20px]' : 'bottom-full mb-[20px]' }}" style="width: {{ $g['w'] }}px;">
                            <h3 class="flex justify-center whitespace-nowrap text-[25px] leading-[33px]"><span data-m="step-title-{{ $loop->index }}" data-mt>{{ $step['title'] }}</span></h3>
                            <p class="text-[18px] font-light leading-[23px]">{{ $step['caption'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Mobile and tablet: vertical list --}}
            <ol class="mt-10 space-y-6 lg:hidden">
                @foreach ($c['ordering']['steps'] as $step)
                    <li class="flex items-center gap-4">
                        <span class="relative grid shrink-0 place-items-center">
                            <img src="{{ asset('images/ordering-step.svg') }}" alt="">
                            <span class="absolute inset-0 grid place-items-center text-[24px] font-medium text-ink leading-[31px]">{{ sprintf('%02d', $loop->iteration) }}</span>
                        </span>
                        <div>
                            <h3 class="text-[20px] leading-[26px]">{{ $step['title'] }}</h3>
                            <p class="text-[16px] font-light leading-[normal]">{{ $step['caption'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Testimonials --}}
    <section class="container-site pb-[56px] pt-[64px] lg:pb-[73px] lg:pt-[80px]">
        <x-section-heading m="testi" :eyebrow="$c['testimonials']['eyebrow']" :title="$c['testimonials']['heading']" />
        <div class="mt-[32px] grid gap-6 md:grid-cols-2 lg:mt-[40px] lg:grid-cols-3 lg:gap-[40px]">
            @foreach ($testimonials as $t)
                <figure data-m="testi-{{ $loop->index }}" class="relative min-h-[300px] rounded-[20px] bg-brand-50 px-[20px] pb-[100px] lg:h-[300px] lg:pb-0 {{ $t['highlight'] ? 'border-t-[3px] border-brand-600 pt-[37px]' : 'pt-[40px]' }}">
                    <blockquote data-m="testi-quote-{{ $loop->index }}" class="leading-[normal] {{ $t['highlight'] ? 'text-[19px] lg:text-[24px]' : 'text-[17px] font-light lg:text-[22px]' }} lg:leading-[29px]">{{ $t['quote'] }}</blockquote>
                    <figcaption class="absolute inset-x-[20px] bottom-[20px] flex items-start gap-[10px]">
                        @if ($t['avatar'])
                            <img data-m="testi-avatar-{{ $loop->index }}" src="{{ HomepageContent::url($t['avatar']) }}" alt="" class="size-[60px] shrink-0 rounded-full object-cover">
                        @else
                            <span class="grid size-[60px] shrink-0 place-items-center rounded-full bg-brand-600 text-[24px] font-medium text-white">{{ mb_substr($t['name'], 0, 1) }}</span>
                        @endif
                        <div class="min-w-0 flex-1 pt-[6px]">
                            <p class="text-[18px] font-medium leading-[normal] lg:text-[20px] lg:leading-[26px]"><span data-m="testi-name-{{ $loop->index }}" data-mt>{{ $t['name'] }}</span></p>
                            <p class="-mt-px text-[15px] font-light leading-[normal] lg:text-[18px] lg:leading-[23px]">{{ $t['role'] }}</p>
                        </div>
                        <div data-m="testi-stars-{{ $loop->index }}" class="mt-[30px] flex shrink-0 lg:mt-[24px]" aria-label="{{ $t['stars'] }} out of 5 stars">
                            @for ($i = 0; $i < (int) $t['stars']; $i++)
                                <span class="block size-[18px] pl-[1.7px] pt-[1.3px] lg:size-[30px] lg:pl-[2.81px] lg:pt-[2.24px] {{ $i ? 'ml-[2px] lg:ml-[5px]' : '' }}"><i class="fa-solid fa-star fa-fit text-[14.6px] text-[#fba500] lg:text-[24.4px]" aria-hidden="true"></i></span>
                            @endfor
                        </div>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </section>

    {{-- Newsletter (the footer continues on the same dark band) --}}
    <section data-m="news-band" id="newsletter" class="bg-brand-900 pt-[56px] text-white lg:pt-[87px]">
        <div class="container-site grid items-end gap-8 lg:grid-cols-[minmax(0,668px)_1fr]">
            <div>
                <p class="text-[18px] leading-[normal] lg:text-[25px] lg:leading-[33px]"><span data-m="news-eyebrow" data-mt>{{ $c['newsletter']['eyebrow'] }}</span></p>
                <h2 data-m="news-heading" class="text-[30px] font-bold leading-[normal] lg:text-[50px] lg:leading-[65px]">{{ $c['newsletter']['heading'] }}</h2>
            </div>
            <div>
                <form action="{{ route('newsletter.subscribe') }}" method="post" class="flex flex-col gap-[10px] sm:flex-row lg:justify-end">
                    @csrf
                    <label for="newsletter-email" class="sr-only">Email address</label>
                    <input data-m="news-input" id="newsletter-email" name="email" type="email" required value="{{ old('email') }}" placeholder="{{ $c['newsletter']['placeholder'] }}"
                        class="h-[52px] w-full rounded-[10px] bg-white pl-[10px] pr-3 text-[18px] font-extralight text-ink placeholder:text-muted focus:outline-none focus:ring-4 focus:ring-brand-600/40 sm:flex-1 lg:h-[60px] lg:max-w-[550px] lg:text-[24px] lg:leading-[31px]">
                    <button data-m="news-btn" type="submit" class="h-[52px] shrink-0 rounded-[10px] bg-brand-50 text-[22px] leading-[normal] text-brand-900 transition hover:bg-white sm:w-[192px] lg:h-[60px] lg:text-[28px] lg:leading-[36px]">{{ $c['newsletter']['button_text'] }}</button>
                </form>
                @if (session('newsletter_status'))
                    <p class="mt-3 text-[16px] text-brand-50 lg:text-right">{{ session('newsletter_status') }}</p>
                @endif
                @error('email')
                    <p class="mt-3 text-[16px] text-red-300 lg:text-right">{{ $message }}</p>
                @enderror
            </div>
        </div>
        <img data-m="news-line" src="{{ asset('images/divider-green.svg') }}" alt="" class="mt-[40px] block h-[1.5px] w-full">
    </section>
@endsection

