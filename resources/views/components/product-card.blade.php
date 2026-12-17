@props(['product', 'primary' => false, 'm' => null])
@php
    $link = route('products.show', $product->slug);
    $pricing = $product->storefrontDisplay();
    $purchasable = $product->isPurchasable();
    $ctaClass = 'mt-auto flex h-[46px] w-full shrink-0 items-center justify-center rounded-[10px] text-[16px] font-medium leading-[normal] transition duration-200 ease-out sm:text-[20px] lg:h-[60px] xl:text-[28px] border-[1.5px] border-muted bg-white text-ink hover:border-brand-600 hover:bg-brand-600 hover:text-white focus-visible:border-brand-600 focus-visible:bg-brand-600 focus-visible:text-white focus-visible:outline-none xl:leading-[36px]';
@endphp
<article class="flex h-full flex-col">
    <a @if ($m) data-m="{{ $m }}-img" @endif href="{{ $link }}" class="block aspect-[340/250] shrink-0 overflow-hidden rounded-[10px] border border-muted bg-white transition hover:border-brand-600">
        @if ($product->image_url)
            <img src="{{ $product->image_url }}" alt="{{ $product->display_name }}" loading="lazy" class="h-full w-full object-contain p-[10px]">
        @else
            <div class="flex h-full w-full flex-col items-center justify-center gap-2 bg-gray-50 text-gray-300">
                <i class="fa-regular fa-image text-[44px]" aria-hidden="true"></i>
                <span class="text-xs text-gray-400">Image coming soon</span>
            </div>
        @endif
    </a>
    <h3 @if ($m) data-m="{{ $m }}-name" @endif class="mt-[14px] break-words text-[16px] leading-[normal] text-ink sm:text-[20px] lg:mt-[20px] xl:text-[25px] xl:leading-[33px]">
        <a href="{{ $link }}" class="hover:text-brand-600">{{ $product->display_name }}</a>
    </h3>
    <div class="mt-[6px] flex flex-wrap items-baseline gap-x-[20px] gap-y-1 lg:mt-[10px]">
        @if ($pricing['show'])
            <span @if ($m) data-m="{{ $m }}-price" data-mt @endif class="text-[18px] font-medium leading-[normal] text-brand-600 xl:text-[25px] xl:leading-[33px]">{{ \App\Models\Product::formatAed((float) $pricing['price']) }}@if ($pricing['has_sale']) <span class="ml-1 text-[0.7em] font-light text-muted line-through">{{ \App\Models\Product::formatAed((float) $pricing['old_price']) }}</span>@endif</span>
        @else
            <span class="text-[16px] font-medium leading-[normal] text-muted xl:text-[20px] xl:leading-[26px]">Price on request</span>
        @endif
        <span @if ($m) data-m="{{ $m }}-sku" data-mt @endif class="text-[14px] leading-[normal] text-ink xl:text-[20px] xl:leading-[26px]"><span class="font-light">SKU:</span> <span class="font-medium">{{ $product->sku }}</span></span>
    </div>
    @unless ($purchasable)
        <p class="mt-2 text-[13px] font-medium text-muted lg:text-[14px]">Trade price on request</p>
    @endunless
    <div class="mt-[20px] flex flex-1 flex-col justify-end lg:mt-[40px]">
        @if ($purchasable)
            <form method="post" action="{{ route('cart.store') }}" class="w-full">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="qty" value="1">
                <button @if ($m) data-m="{{ $m }}-btn" @endif type="submit" class="{{ $ctaClass }}">
                    Add to Cart
                </button>
            </form>
        @else
            <a @if ($m) data-m="{{ $m }}-btn" @endif href="{{ route('quote', ['sku' => $product->sku]) }}" class="{{ $ctaClass }}">
                Request a Quote
            </a>
        @endif
    </div>
</article>
