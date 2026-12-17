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
    <section data-m="hero" class="relative z-0 min-h-[460px] overflow-hidden bg-black lg:min-h-0 lg:aspect-[1920/800]">
        <img src="{{ HomepageContent::url($c['hero']['image']) }}" alt="{{ $c['hero']['heading'] ?? 'Babji Trading LLC' }}" class="absolute inset-0 -z-20 h-full w-full object-cover lg:inset-auto lg:left-[-8.802%] lg:top-[-11.875%] lg:h-auto lg:w-[121.615%] lg:max-w-none">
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
    <section data-m="brands-band" class="overflow-x-clip border-y-[5px] border-brand-600 bg-brand-50 py-[56px] lg:py-[75px]">
        <div class="container-site">
            <x-section-heading m="brands" :eyebrow="$c['brands']['eyebrow']" :title="$c['brands']['heading']" />
            <div class="mt-[40px] grid grid-cols-2 gap-4 sm:grid-cols-3 lg:mt-[62px] lg:grid-cols-5 lg:gap-[30px]">
                @foreach ($brands as $brand)
                    <a data-m="brand-{{ $loop->index }}" href="{{ route('products.index', ['brand' => $brand->slug]) }}" title="{{ $brand->name }}"
                        class="grid h-[96px] place-items-center rounded-[8px] bg-white px-4 transition hover:shadow-[3px_3px_20px_0px_#00000033] lg:h-[120px]">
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
    <section data-m="order-band" class="overflow-x-clip bg-brand-600 py-[56px] text-white lg:py-[80px]">
        <div class="container-site">
            {{-- Figma places this eyebrow 3px left of centre. --}}
            <x-section-heading m="order" eyebrow-class="lg:-ml-[6px]" :light="true" :eyebrow="$c['ordering']['eyebrow']" :title="$c['ordering']['heading']" />

            {{-- Desktop: numbered steps sitting on the dashed path from the design --}}
            <div data-m="order-path" class="relative mb-[108px] mt-[151px] hidden lg:block" aria-hidden="true">
                <img src="{{ asset('images/ordering-path.svg') }}" alt="" class="block h-auto w-full">
                @foreach (array_slice($c['ordering']['steps'], 0, 4) as $step)
                    @php
                        $g = $stepGeometry[$loop->index];
                    @endphp
                    <div class="absolute -translate-x-1/2 -translate-y-1/2" style="left: {{ $g['x'] }}%; top: {{ $g['y'] }}%;">
                        <div data-m="step-{{ $loop->index }}" class="relative grid place-items-center">
                            <img src="{{ asset('images/ordering-step.svg') }}" alt="">
                            <span class="absolute inset-0 grid place-items-center text-[28px] font-medium leading-[36px] text-ink">{{ sprintf('%02d', $loop->iteration) }}</span>
                        </div>
                        <div class="absolute left-1/2 -translate-x-1/2 text-center {{ $g['below'] ? 'top-full mt-[20px]' : 'bottom-full mb-[20px]' }}" style="width: {{ $g['w'] }}px;">
                            <p class="flex justify-center whitespace-nowrap text-[25px] font-medium leading-[33px]"><span data-m="step-title-{{ $loop->index }}" data-mt>{{ $step['title'] }}</span></p>
                            <p class="text-[18px] font-light leading-[23px]">{{ $step['caption'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- One accessible list for all viewports; visual layouts below are decorative mirrors. --}}
            <ol class="sr-only">
                @foreach ($c['ordering']['steps'] as $step)
                    <li>{{ sprintf('%02d', $loop->iteration) }}. {{ $step['title'] }} — {{ $step['caption'] }}</li>
                @endforeach
            </ol>

            {{-- Mobile and tablet: vertical list --}}
            <ol class="mt-10 space-y-6 lg:hidden" aria-hidden="true">
                @foreach ($c['ordering']['steps'] as $step)
                    <li class="flex items-center gap-4">
                        <span class="relative grid shrink-0 place-items-center">
                            <img src="{{ asset('images/ordering-step.svg') }}" alt="">
                            <span class="absolute inset-0 grid place-items-center text-[24px] font-medium text-ink leading-[31px]">{{ sprintf('%02d', $loop->iteration) }}</span>
                        </span>
                        <div>
                            <p class="text-[20px] font-medium leading-[26px]">{{ $step['title'] }}</p>
                            <p class="text-[16px] font-light leading-[normal]">{{ $step['caption'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Testimonials slider: the center card always gets the green top border. --}}
    @php
        $testimonialSlides = collect($testimonials)->values();
        $testimonialCount = $testimonialSlides->count();
        $testimonialStart = $testimonialCount >= 3 ? 1 : 0;
        $testimonialOffsets = $testimonialCount >= 3 ? [-1, 0, 1] : [0];
    @endphp
    <section class="container-site overflow-x-clip pb-[56px] pt-[64px] lg:pb-[73px] lg:pt-[80px]"
        aria-roledescription="carousel" aria-label="Testimonials"
        x-data="{
            active: {{ (int) $testimonialStart }},
            count: {{ $testimonialCount }},
            timer: null,
            paused: false,
            startX: null,
            reduced: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
            at(offset) { return (this.active + offset + this.count) % this.count; },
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
        tabindex="0"
        x-on:keydown.left.prevent="prev()" x-on:keydown.right.prevent="next()">
        <x-section-heading m="testi" :eyebrow="$c['testimonials']['eyebrow']" :title="$c['testimonials']['heading']" />

        <div class="relative mt-[32px] lg:mt-[40px]">
            {{-- Mobile: one highlighted card --}}
            <div class="lg:hidden">
                @foreach ($testimonialSlides as $index => $t)
                    <figure x-show="active === {{ $index }}" x-cloak
                        class="relative min-h-[300px] rounded-[20px] border-t-[3px] border-brand-600 bg-brand-50 px-5 pb-[100px] pt-[37px]">
                        <blockquote class="text-[19px] leading-normal">{{ $t['quote'] }}</blockquote>
                        <figcaption class="absolute inset-x-5 bottom-5 flex items-start gap-2.5">
                            @if (! empty($t['avatar']))
                                <img src="{{ HomepageContent::url($t['avatar']) }}" alt="{{ $t['name'] ?? 'Customer' }}" class="size-[60px] shrink-0 rounded-full object-cover">
                            @else
                                <span class="grid size-[60px] shrink-0 place-items-center rounded-full bg-brand-600 text-[24px] font-medium text-white">{{ mb_substr($t['name'], 0, 1) }}</span>
                            @endif
                            <div class="min-w-0 flex-1 pt-1.5">
                                <p class="text-[18px] font-medium">{{ $t['name'] }}</p>
                                <p class="text-[15px] font-light">{{ $t['role'] ?? '' }}</p>
                            </div>
                            <div class="mt-[30px] flex shrink-0" aria-label="{{ (int) $t['stars'] }} out of 5 stars">
                                @for ($i = 0; $i < (int) $t['stars']; $i++)
                                    <span class="block size-[18px] {{ $i ? 'ml-[2px]' : '' }}"><i class="fa-solid fa-star fa-fit text-[14.6px] text-[#fba500]" aria-hidden="true"></i></span>
                                @endfor
                            </div>
                        </figcaption>
                    </figure>
                @endforeach
            </div>

            {{-- Desktop: 3 cards with real gap; center always has green top border --}}
            <div class="mx-auto hidden max-w-full px-12 lg:block xl:px-16">
                <div class="grid {{ $testimonialCount >= 3 ? 'grid-cols-3 gap-10' : 'mx-auto max-w-[480px] grid-cols-1' }}">
                    @foreach ($testimonialOffsets as $slot => $offset)
                        <div class="relative">
                            @foreach ($testimonialSlides as $index => $t)
                                <figure x-show="at({{ $offset }}) === {{ $index }}" x-cloak
                                    class="flex min-h-[300px] flex-col rounded-[20px] bg-brand-50 px-5 pb-[100px] {{ $offset === 0 ? 'border-t-[3px] border-brand-600 pt-[37px]' : 'border-t-[3px] border-transparent pt-10' }}">
                                    <blockquote class="flex-1 leading-[29px] {{ $offset === 0 ? 'text-[24px]' : 'text-[22px] font-light' }}">{{ $t['quote'] }}</blockquote>
                                    <figcaption class="absolute inset-x-5 bottom-5 flex items-start gap-2.5">
                                        @if (! empty($t['avatar']))
                                            <img src="{{ HomepageContent::url($t['avatar']) }}" alt="{{ $t['name'] ?? 'Customer' }}" class="size-[60px] shrink-0 rounded-full object-cover">
                                        @else
                                            <span class="grid size-[60px] shrink-0 place-items-center rounded-full bg-brand-600 text-[24px] font-medium text-white">{{ mb_substr($t['name'], 0, 1) }}</span>
                                        @endif
                                        <div class="min-w-0 flex-1 pt-1.5">
                                            <p class="text-[20px] font-medium leading-[26px]">{{ $t['name'] }}</p>
                                            <p class="text-[18px] font-light leading-[23px]">{{ $t['role'] ?? '' }}</p>
                                        </div>
                                        <div class="mt-6 flex shrink-0" aria-label="{{ (int) $t['stars'] }} out of 5 stars">
                                            @for ($i = 0; $i < (int) $t['stars']; $i++)
                                                <span class="block size-[30px] {{ $i ? 'ml-[5px]' : '' }}"><i class="fa-solid fa-star fa-fit text-[24.4px] text-[#fba500]" aria-hidden="true"></i></span>
                                            @endfor
                                        </div>
                                    </figcaption>
                                </figure>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($testimonialCount > 1)
                <button type="button" x-on:click="prev()" aria-label="Previous testimonial"
                    class="absolute left-0 top-[150px] z-10 grid size-10 cursor-pointer place-items-center rounded-full border border-muted bg-white text-ink shadow-sm transition hover:border-brand-600 hover:text-brand-600 lg:left-0 lg:size-12">
                    <i class="fa-solid fa-chevron-left text-[16px] lg:text-[18px]" aria-hidden="true"></i>
                </button>
                <button type="button" x-on:click="next()" aria-label="Next testimonial"
                    class="absolute right-0 top-[150px] z-10 grid size-10 cursor-pointer place-items-center rounded-full border border-muted bg-white text-ink shadow-sm transition hover:border-brand-600 hover:text-brand-600 lg:right-0 lg:size-12">
                    <i class="fa-solid fa-chevron-right text-[16px] lg:text-[18px]" aria-hidden="true"></i>
                </button>
                <div class="mt-8 flex justify-center gap-2.5" role="tablist" aria-label="Choose testimonial">
                    @foreach ($testimonialSlides as $index => $t)
                        <button type="button" role="tab" x-on:click="go({{ $index }})" aria-label="Go to testimonial {{ $index + 1 }}"
                            class="h-2.5 cursor-pointer rounded-full transition-all duration-300 hover:bg-brand-500"
                            x-bind:class="active === {{ $index }} ? 'w-7 bg-brand-600' : 'w-2.5 bg-brand-200'"
                            x-bind:aria-selected="active === {{ $index }}"
                            x-bind:aria-current="active === {{ $index }} ? 'true' : null"></button>
                    @endforeach
                </div>
            @endif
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
                    <button data-m="news-btn" type="submit" class="h-[52px] shrink-0 cursor-pointer rounded-[10px] bg-brand-50 text-[22px] leading-[normal] text-brand-900 transition hover:bg-white sm:w-[192px] lg:h-[60px] lg:text-[28px] lg:leading-[36px]">{{ $c['newsletter']['button_text'] }}</button>
                </form>
                @if (session('newsletter_status'))
                    <p class="mt-3 text-[16px] text-brand-50 lg:text-right">{{ session('newsletter_status') }}</p>
                @endif
                @error('email')
                    <p class="mt-3 text-[16px] text-red-300 lg:text-right">{{ $message }}</p>
                @enderror
            </div>
        </div>
        <img data-m="news-line" src="{{ asset('images/divider-green.svg') }}" alt="" role="presentation" class="mt-[40px] block h-[1.5px] w-full">
    </section>
@endsection

