@extends('layouts.app')

@use('App\Support\HomepageContent')
@php($bc = HomepageContent::get()['brands_page'])

@section('title', $bc['heading'])

@section('content')
    <section class="container-site pb-[56px] pt-[40px] lg:pb-[100px] lg:pt-[64px]">
        <x-section-heading :eyebrow="$bc['eyebrow']" :title="$bc['heading']" :subtitle="$bc['subtitle'] ?: null" heading-tag="h1" />

        @if ($brands->isEmpty())
            <p class="mt-[40px] text-center text-[16px] font-light text-ink lg:text-[18px]">{{ $bc['empty_text'] }}</p>
        @else
            <div class="mt-[32px] grid grid-cols-2 gap-4 sm:grid-cols-3 lg:mt-[48px] lg:grid-cols-4 lg:gap-[40px]">
                @foreach ($brands as $brand)
                    @php($url = route('products.index', ['brand' => $brand->slug]))
                    <article class="flex flex-col rounded-[10px] border border-muted bg-white p-4 text-center lg:p-[24px]">
                        <a href="{{ $url }}" title="{{ $brand->name }}" class="grid h-[96px] place-items-center rounded-[8px] bg-white transition hover:shadow-[3px_3px_20px_0px_#00000033] lg:h-[140px]">
                            @if ($brand->logo)
                                <img src="{{ asset('storage/'.$brand->logo) }}" alt="{{ $brand->name }}" loading="lazy" class="h-[80px] w-full max-w-[188px] object-contain lg:h-[120px]">
                            @else
                                <span class="text-[20px] font-bold leading-[26px]">{{ $brand->name }}</span>
                            @endif
                        </a>
                        <h3 class="mt-[14px] line-clamp-2 break-words text-[18px] font-medium leading-[normal] text-ink lg:mt-[20px] lg:text-[25px] lg:leading-[33px]">
                            <a href="{{ $url }}" class="hover:text-brand-600">{{ $brand->name }}</a>
                        </h3>
                        <p class="text-[14px] font-light leading-[normal] text-ink lg:text-[18px] lg:leading-[23px]">{{ number_format($brand->products_count) }} {{ \Illuminate\Support\Str::plural('product', $brand->products_count) }}</p>
                        {{-- Neutral button, green only on hover/focus (same as the product cards). --}}
                        <a href="{{ $url }}" class="mt-[20px] flex h-[46px] w-full shrink-0 items-center justify-center rounded-[10px] border-[1.5px] border-muted bg-white text-[16px] font-medium leading-[normal] text-ink transition duration-200 ease-out hover:border-brand-600 hover:bg-brand-600 hover:text-white focus-visible:border-brand-600 focus-visible:bg-brand-600 focus-visible:text-white focus-visible:outline-none sm:text-[18px] lg:mt-[28px] lg:h-[56px] lg:text-[22px]">
                            {{ $bc['button_text'] }}
                        </a>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
