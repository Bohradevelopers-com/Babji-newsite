@extends('layouts.app')

@section('title', $page->meta_title ?: $page->title)
@section('description', $page->meta_description ?: \Illuminate\Support\Str::limit(strip_tags((string) $page->content), 160))
@section('page_head')
    <x-page-assets :page="$page" />
@endsection
@section('page_foot')
    <x-page-scripts :page="$page" />
@endsection

@section('content')
    {{-- Intro --}}
    <section class="border-b border-brand-100 bg-brand-50/60">
        <div class="container-site pb-[48px] pt-[40px] lg:pb-[72px] lg:pt-[64px]">
            @if ($page->eyebrow)
                <p class="text-[14px] font-medium uppercase tracking-wide text-brand-600 lg:text-[16px]">{{ $page->eyebrow }}</p>
            @endif
            <h1 class="mt-2 max-w-[720px] text-[32px] font-medium leading-tight text-ink lg:text-[48px]">{{ $page->title }}</h1>
            <p class="mt-5 max-w-[640px] text-[17px] font-light leading-relaxed text-ink lg:mt-6 lg:text-[20px] lg:leading-[1.45]">
                Hardware, furniture fittings and tools from Dubai since 1995 — import, warehousing, local supply and export.
            </p>
            @if ($page->hero_image_url)
                <img src="{{ $page->hero_image_url }}" alt="" class="mt-10 aspect-[21/9] w-full rounded-[12px] object-cover lg:mt-12">
            @endif
        </div>
    </section>

    {{-- Story --}}
    <section class="container-site py-[48px] lg:py-[80px]">
        <div class="mx-auto max-w-[760px]">
            <div class="prose-product text-[17px] leading-relaxed text-ink lg:text-[19px]">
                {!! $page->content !!}
            </div>
        </div>
    </section>

    {{-- Brands — one logo per tile, homepage-style grid --}}
    @if ($brands->isNotEmpty())
        <section class="overflow-x-clip border-y-[5px] border-brand-600 bg-brand-50 py-[56px] lg:py-[80px]">
            <div class="container-site">
                <p class="text-center text-[14px] font-medium uppercase tracking-wide text-brand-600 lg:text-[16px]">Partner brands</p>
                <h2 class="mt-2 text-center text-[28px] font-medium leading-tight text-ink lg:text-[40px]">Brands we represent</h2>
                <div class="mx-auto mt-[36px] grid max-w-[1100px] grid-cols-2 gap-4 sm:grid-cols-3 lg:mt-[56px] lg:grid-cols-4 lg:gap-[30px]">
                    @foreach ($brands as $brand)
                        <a href="{{ route('products.index', ['brand' => $brand->slug]) }}" title="{{ $brand->name }}"
                            class="flex h-[100px] items-center justify-center overflow-hidden rounded-[8px] bg-white px-4 transition hover:shadow-[3px_3px_20px_0px_#00000033] lg:h-[120px]">
                            @if ($brand->logo)
                                <img src="{{ asset('storage/'.$brand->logo) }}" alt="{{ $brand->name }}" loading="lazy" width="188" height="100" class="max-h-[80px] w-auto max-w-full object-contain lg:max-h-[100px]">
                            @else
                                <span class="text-center text-[16px] font-bold leading-[22px] lg:text-[20px]">{{ $brand->name }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
                <div class="mt-10 text-center lg:mt-12">
                    <a href="{{ route('brands') }}" class="inline-flex h-[48px] items-center justify-center rounded-[10px] border-[1.5px] border-muted bg-white px-6 text-[16px] font-medium text-ink transition hover:border-brand-600 hover:bg-brand-600 hover:text-white lg:h-[56px] lg:text-[18px]">
                        View all brands
                    </a>
                </div>
            </div>
        </section>
    @endif

    {{-- Visit --}}
    <section class="container-site overflow-x-clip py-[56px] lg:py-[80px]">
        <div class="mx-auto max-w-[760px] rounded-[12px] bg-brand-900 px-6 py-10 text-white lg:px-12 lg:py-14">
            <h2 class="text-[24px] font-medium leading-tight lg:text-[32px]">Visit our showroom</h2>
            <p class="mt-3 text-[16px] font-light leading-relaxed text-white/85 lg:text-[18px]">
                Come see the range in Dubai, or tell us how we can improve — your suggestions help us stay accurate and sincere in our commitments.
            </p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:gap-4">
                <a href="{{ route('contact') }}" class="inline-flex h-[48px] items-center justify-center rounded-[10px] bg-brand-50 px-6 text-[16px] font-medium text-brand-900 transition hover:bg-white lg:h-[56px] lg:text-[18px]">
                    Contact us
                </a>
                <a href="{{ route('quote') }}" class="inline-flex h-[48px] items-center justify-center rounded-[10px] border border-white/30 px-6 text-[16px] font-medium text-white transition hover:border-white hover:bg-white/10 lg:h-[56px] lg:text-[18px]">
                    Request a quote
                </a>
            </div>
        </div>
    </section>
@endsection
