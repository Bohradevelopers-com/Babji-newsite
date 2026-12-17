@extends('layouts.app')

@use('App\Support\HomepageContent')
@php
    $cc = HomepageContent::get()['catalogue'];
    $heading = $forcedHeading ?? $category?->name ?? $brand?->name ?? ($q !== '' ? 'Results for “'.$q.'”' : $cc['heading']);
    $listingRoute = match ($forcedHeading ?? '') {
        'New Stock Arrivals', 'New arrivals' => 'new-arrivals',
        'Special Offers', 'Offers' => 'offers',
        'Stock Clearance' => 'stock-clearance',
        default => 'products.index',
    };
    $filterUrl = function (array $override = []) use ($q, $brand, $category, $listingRoute) {
        $params = array_merge(['q' => $q, 'brand' => $brand?->slug, 'category' => $category?->slug], $override);

        return route($listingRoute, array_filter($params, fn ($v) => filled($v)));
    };
    // Ids of the selected category and its parents, so the tree stays open on the active branch.
    $activeIds = [];
    for ($node = $category; $node; $node = $node->parent) { $activeIds[] = $node->id; }
@endphp

@section('title', $heading)

@section('content')
    <section class="container-site pb-[56px] pt-[40px] lg:pb-[100px] lg:pt-[64px]">
        <x-section-heading :center="false" :eyebrow="$cc['eyebrow']" :title="$heading" heading-tag="h1" />
        <p class="mt-[10px] text-[15px] font-light leading-[normal] text-ink lg:text-[18px] lg:leading-[23px]">{{ number_format($products->total()) }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}</p>
        @if (($uncategorisedCount ?? 0) > 0 && ! $category)
            <p class="mt-2 text-[14px] text-muted">{{ number_format($uncategorisedCount) }} products are not assigned to a category yet.</p>
        @endif

        {{-- Applied filters, each removable. --}}
        @if ($q !== '' || $brand || $category)
            <ul class="mt-[20px] flex flex-wrap gap-[10px] text-[15px] lg:text-[18px]">
                @if ($category)
                    <li><a href="{{ $filterUrl(['category' => null]) }}" class="inline-flex items-center gap-2 rounded-[10px] border border-muted bg-white px-4 py-2 text-ink transition hover:border-brand-600 hover:text-brand-600">Category: {{ $category->name }} <i class="fa-solid fa-xmark text-[13px]" aria-hidden="true"></i><span class="sr-only">Remove</span></a></li>
                @endif
                @if ($brand)
                    <li><a href="{{ $filterUrl(['brand' => null]) }}" class="inline-flex items-center gap-2 rounded-[10px] border border-muted bg-white px-4 py-2 text-ink transition hover:border-brand-600 hover:text-brand-600">Brand: {{ $brand->name }} <i class="fa-solid fa-xmark text-[13px]" aria-hidden="true"></i><span class="sr-only">Remove</span></a></li>
                @endif
                @if ($q !== '')
                    <li><a href="{{ $filterUrl(['q' => null]) }}" class="inline-flex items-center gap-2 rounded-[10px] border border-muted bg-white px-4 py-2 text-ink transition hover:border-brand-600 hover:text-brand-600">Search: {{ $q }} <i class="fa-solid fa-xmark text-[13px]" aria-hidden="true"></i><span class="sr-only">Remove</span></a></li>
                @endif
                <li><a href="{{ route($listingRoute) }}" class="inline-flex items-center px-2 py-2 text-brand-600 hover:underline">Clear all</a></li>
            </ul>
        @endif

        <div class="mt-[32px] lg:mt-[48px] lg:grid lg:grid-cols-[320px_minmax(0,1fr)] lg:gap-[40px]">
            <aside class="mb-8 lg:mb-0">
                <input type="checkbox" id="filters-toggle" class="peer sr-only">
                <label for="filters-toggle" class="flex h-[48px] cursor-pointer items-center justify-center gap-2 rounded-[10px] border-[1.5px] border-muted bg-white text-[18px] font-medium text-ink transition hover:border-brand-600 hover:text-brand-600 peer-checked:border-brand-600 peer-checked:text-brand-600 lg:hidden">
                    <i class="fa-solid fa-sliders" aria-hidden="true"></i> {{ $cc['filters_label'] }}
                </label>
                <div class="mt-4 hidden space-y-6 peer-checked:block lg:mt-0 lg:block">
                    <div class="rounded-[10px] border border-muted bg-white p-5">
                        <h2 class="text-[20px] font-medium leading-[26px] text-ink lg:text-[25px] lg:leading-[33px]">{{ $cc['categories_title'] }}</h2>
                        <ul class="mt-3 space-y-1 text-[16px] leading-[normal] lg:text-[18px]">
                            <li>
                                <a href="{{ $filterUrl(['category' => null]) }}" class="flex items-center justify-between rounded-[6px] px-3 py-2 transition hover:bg-brand-50 {{ ! $category ? 'bg-brand-50 font-medium text-brand-600' : 'text-ink' }}">
                                    <span>All categories</span>
                                </a>
                            </li>
                            @foreach ($categories as $cat)
                                @php($open = in_array($cat->id, $activeIds))
                                <li>
                                    <a href="{{ $filterUrl(['category' => $cat->slug]) }}" class="flex items-center justify-between gap-3 rounded-[6px] px-3 py-2 transition hover:bg-brand-50 {{ $open ? 'font-medium text-brand-600' : 'text-ink' }} {{ $category?->id === $cat->id ? 'bg-brand-50' : '' }}">
                                        <span class="min-w-0 break-words">{{ \Illuminate\Support\Str::title(strtolower($cat->name)) }}</span>
                                        <span class="shrink-0 text-[14px] font-light {{ ($categoryCounts[$cat->id] ?? 0) > 0 ? 'text-muted' : 'text-muted/60' }}">{{ $categoryCounts[$cat->id] ?? 0 }}</span>
                                    </a>
                                    @if ($cat->children->isNotEmpty() && $open)
                                        <ul class="ml-4 mt-1 space-y-1 border-l border-muted/40 pl-2 text-[15px] lg:text-[17px]">
                                            @foreach ($cat->children as $sub)
                                                <li>
                                                    <a href="{{ $filterUrl(['category' => $sub->slug]) }}" class="flex items-center justify-between gap-3 rounded-[6px] px-3 py-1.5 transition hover:bg-brand-50 {{ in_array($sub->id, $activeIds) ? 'bg-brand-50 font-medium text-brand-600' : 'text-ink' }}">
                                                        <span class="min-w-0 break-words">{{ \Illuminate\Support\Str::title(strtolower($sub->name)) }}</span>
                                                        <span class="shrink-0 text-[14px] font-light text-muted">{{ $categoryCounts[$sub->id] ?? 0 }}</span>
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    @if ($brands->isNotEmpty())
                        <div class="rounded-[10px] border border-muted bg-white p-5">
                            <h2 class="text-[20px] font-medium leading-[26px] text-ink lg:text-[25px] lg:leading-[33px]">{{ $cc['brands_title'] }}</h2>
                            <ul class="mt-3 space-y-1 text-[16px] leading-[normal] lg:text-[18px]">
                                @foreach ($brands as $b)
                                    <li>
                                        <a href="{{ $filterUrl(['brand' => $brand?->id === $b->id ? null : $b->slug]) }}" class="flex items-center justify-between gap-3 rounded-[6px] px-3 py-2 transition hover:bg-brand-50 {{ $brand?->id === $b->id ? 'bg-brand-50 font-medium text-brand-600' : 'text-ink' }}">
                                            <span class="min-w-0 break-words">{{ $b->name }}</span>
                                            <span class="shrink-0 text-[14px] font-light text-muted">{{ $b->products_count }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </aside>

            <div>
                @if ($products->isEmpty())
                    <div class="rounded-[10px] border border-dashed border-muted p-10 text-center lg:p-16">
                        <p class="text-[20px] font-medium leading-[26px] text-ink lg:text-[25px] lg:leading-[33px]">{{ $cc['empty_title'] }}</p>
                        <p class="mx-auto mt-2 max-w-[560px] text-[15px] font-light leading-[normal] text-ink lg:text-[18px] lg:leading-[23px]">{{ $cc['empty_text'] }}</p>
                        <a href="{{ route('quote') }}" class="mt-6 inline-flex h-[48px] items-center justify-center rounded-[10px] bg-brand-600 px-6 text-[18px] font-medium text-white transition hover:bg-brand-700">Request a Quote</a>
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-3 lg:gap-x-[40px] lg:gap-y-[56px]">
                        @foreach ($products as $product)
                            <x-product-card :product="$product" />
                        @endforeach
                    </div>
                    <div class="mt-12">
                        {{ $products->links() }}
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
