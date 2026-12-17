@extends('layouts.app')

@php
    $metaDescription = $product->meta_description
        ?: \Illuminate\Support\Str::limit(strip_tags((string) ($product->short_description ?: $product->description)), 160)
        ?: ($product->display_name.' — SKU '.$product->sku.' from Babji Trading LLC.');
@endphp
@section('title', $product->meta_title ?: $product->display_name)
@section('description', $metaDescription)
@section('og_type', 'product')
@section('og_image', $product->image_url ?: asset('images/logo.png'))
@section('canonical', route('products.show', $product->slug))

@section('page_head')
    @php
        $pricing = $product->storefrontDisplay();
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->display_name,
            'sku' => $product->sku,
            'url' => route('products.show', $product->slug),
            'image' => array_values(array_filter([$product->image_url])),
            'brand' => $product->brand?->name ? ['@type' => 'Brand', 'name' => $product->brand->name] : null,
            'offers' => ! empty($pricing['show']) ? [
                '@type' => 'Offer',
                'priceCurrency' => 'AED',
                'price' => number_format((float) $pricing['price'], 2, '.', ''),
                'availability' => 'https://schema.org/InStock',
                'url' => route('products.show', $product->slug),
            ] : null,
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode(array_filter($schema), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@section('content')
    <section class="container-site pb-[56px] pt-[32px] lg:pb-[100px] lg:pt-[48px]">
        <nav class="mb-6 text-[14px] text-muted lg:text-[16px]" aria-label="Breadcrumb">
            <ol class="flex flex-wrap items-center gap-2">
                <li><a href="{{ route('home') }}" class="hover:text-brand-600">Home</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('products.index') }}" class="hover:text-brand-600">Products</a></li>
                @foreach ($product->categoryChain() as $cat)
                    <li aria-hidden="true">/</li>
                    <li><a href="{{ route('products.index', ['category' => $cat->slug]) }}" class="hover:text-brand-600">{{ $cat->name }}</a></li>
                @endforeach
                <li aria-hidden="true">/</li>
                <li class="text-ink">{{ $product->display_name }}</li>
            </ol>
        </nav>

        <div class="grid gap-10 lg:grid-cols-2 lg:gap-16">
            <div>
                <div class="overflow-hidden rounded-[10px] border border-muted bg-white">
                    @if ($product->image_url)
                        <img src="{{ $product->image_url }}" alt="{{ $product->display_name }}" class="aspect-square w-full object-contain p-6">
                    @else
                        <div class="flex aspect-square items-center justify-center bg-gray-50 text-gray-300">
                            <i class="fa-regular fa-image text-[64px]" aria-hidden="true"></i>
                        </div>
                    @endif
                </div>
                @if (! empty($product->gallery))
                    <ul class="mt-4 grid grid-cols-4 gap-3 sm:grid-cols-5">
                        @foreach ($product->gallery as $image)
                            <li class="overflow-hidden rounded-[8px] border border-muted bg-white">
                                <img src="{{ asset('storage/'.$image) }}" alt="" class="aspect-square w-full object-contain p-2">
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div>
                <p class="text-[14px] font-medium uppercase tracking-wide text-brand-600">
                    @if ($product->is_new_arrival) New arrival @endif
                    @if ($product->is_special_offer) · Offer @endif
                    @if ($product->brand) · {{ $product->brand->name }} @endif
                </p>
                <h1 class="mt-2 text-[28px] font-medium leading-tight text-ink lg:text-[40px] lg:leading-[48px]">{{ $product->display_name }}</h1>

                @php($pricing = $product->storefrontDisplay())
                <div class="mt-4 flex flex-wrap items-baseline gap-x-4 gap-y-1">
                    @if ($pricing['show'])
                        <span class="text-[28px] font-medium text-brand-600 lg:text-[36px]">{{ \App\Models\Product::formatAed((float) $pricing['price']) }}</span>
                        @if ($pricing['has_sale'])
                            <span class="text-[18px] text-muted line-through">{{ \App\Models\Product::formatAed((float) $pricing['old_price']) }}</span>
                        @endif
                    @else
                        <span class="text-[22px] font-medium text-muted">Price on request</span>
                    @endif
                </div>
                @unless ($product->isPurchasable())
                    <p class="mt-2 text-[14px] font-medium text-muted lg:text-[15px]">Trade price on request</p>
                @endunless

                <dl class="mt-6 space-y-2 text-[16px] lg:text-[18px]">
                    <div class="flex gap-2"><dt class="font-medium text-ink">SKU:</dt><dd class="text-muted">{{ $product->sku }}</dd></div>
                    <div class="flex gap-2">
                        <dt class="font-medium text-ink">Availability:</dt>
                        <dd class="{{ $product->stock_status === 'in_stock' ? 'text-brand-600' : 'text-muted' }}">
                            {{ str_replace('_', ' ', \Illuminate\Support\Str::ucfirst($product->stock_status ?? 'unknown')) }}
                        </dd>
                    </div>
                    @if ($product->brand)
                        <div class="flex gap-2"><dt class="font-medium text-ink">Brand:</dt><dd><a href="{{ route('products.index', ['brand' => $product->brand->slug]) }}" class="text-brand-600 hover:underline">{{ $product->brand->name }}</a></dd></div>
                    @endif
                </dl>

                @if (filled($product->short_description))
                    <p class="mt-6 max-w-[540px] text-[16px] font-light leading-relaxed text-ink lg:text-[18px] lg:leading-[1.5]">{{ $product->short_description }}</p>
                @endif

                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="inline-flex h-[52px] min-w-[200px] flex-1 items-center justify-center gap-2 rounded-[10px] bg-[#25d366] px-5 text-[16px] font-medium text-white transition hover:opacity-90 lg:text-[18px]">
                        <i class="fa-brands fa-whatsapp text-[22px]" aria-hidden="true"></i>
                        {{ $site['whatsapp_label'] ?? 'Enquire on WhatsApp' }}
                    </a>
                    <a href="{{ $emailUrl }}" class="inline-flex h-[52px] min-w-[200px] flex-1 items-center justify-center gap-2 rounded-[10px] bg-brand-600 px-5 text-[16px] font-medium text-white transition hover:bg-brand-700 lg:text-[18px]">
                        <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                        {{ $site['enquire_email_label'] ?? 'Enquire on Email' }}
                    </a>
                </div>

                {{-- #pdp-buy scroll-margin in app.css clears the compact sticky header. --}}
                <div id="pdp-buy" class="mt-4 flex flex-wrap gap-3">
                    @if ($product->isPurchasable())
                        <form method="post" action="{{ route('cart.store') }}" class="flex flex-wrap items-center gap-3">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            <label class="sr-only" for="pdp-qty">Quantity</label>
                            <input id="pdp-qty" type="number" name="qty" min="1" max="999" value="1" class="h-[48px] w-20 rounded-[10px] border-[1.5px] border-muted px-3 text-center focus:border-brand-600 focus:outline-none">
                            <button type="submit" class="inline-flex h-[48px] items-center justify-center rounded-[10px] border-[1.5px] border-brand-600 bg-brand-600 px-5 text-[16px] font-medium text-white transition hover:bg-brand-700">
                                Add to Cart
                            </button>
                        </form>
                    @endif
                    <a href="{{ route('quote', ['sku' => $product->sku]) }}" class="inline-flex h-[48px] items-center justify-center rounded-[10px] border-[1.5px] border-muted bg-white px-5 text-[16px] font-medium text-ink transition hover:border-brand-600 hover:bg-brand-600 hover:text-white">
                        Request a Quote
                    </a>
                    <button
                        type="button"
                        data-wishlist-toggle="{{ $product->id }}"
                        data-wishlist-sku="{{ $product->sku }}"
                        data-wishlist-name="{{ $product->display_name }}"
                        data-wishlist-image="{{ $product->image_url }}"
                        data-wishlist-url="{{ route('products.show', $product->slug) }}"
                        aria-pressed="false"
                        class="inline-flex h-[48px] items-center justify-center gap-2 rounded-[10px] border-[1.5px] border-muted bg-white px-5 text-[16px] font-medium text-ink transition hover:border-brand-600 hover:text-brand-600"
                    >
                        <i data-wishlist-icon class="fa-regular fa-heart" aria-hidden="true"></i>
                        <span data-wishlist-label>Save</span>
                    </button>
                </div>

                @if (! empty($product->specifications))
                    <div class="mt-10">
                        <h2 class="text-[20px] font-medium text-ink lg:text-[24px]">Specifications</h2>
                        <ul class="mt-3 space-y-2 text-[16px] text-ink lg:text-[18px]">
                            @foreach ($product->specifications as $spec)
                                <li class="flex gap-2"><span class="text-brand-600">•</span><span>{{ is_array($spec) ? implode(' — ', array_filter($spec)) : $spec }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($product->description)
                    <div class="prose-product mt-10 max-w-none text-[16px] leading-relaxed text-ink lg:text-[18px]">
                        <h2 class="mb-3 text-[20px] font-medium lg:text-[24px]">Description</h2>
                        {!! $product->description !!}
                    </div>
                @endif
            </div>
        </div>

        @if ($related->isNotEmpty())
            <div class="mt-16 lg:mt-24">
                <x-section-heading :center="false" eyebrow="Related" title="You may also need" />
                <div class="mt-8 grid grid-cols-2 gap-x-4 gap-y-10 sm:grid-cols-3 lg:grid-cols-4 lg:gap-x-8">
                    @foreach ($related as $item)
                        <x-product-card :product="$item" />
                    @endforeach
                </div>
            </div>
        @endif
    </section>
@endsection
