@props(['product', 'primary' => false, 'm' => null])
@php($link = route('products.index', ['q' => $product->sku]))
{{-- Fixed height (483px at desktop, as in Figma) so product data never changes the row height. --}}
<article class="flex flex-col overflow-hidden lg:h-[483px]">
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
    {{-- Two lines as in Figma; longer names are clamped with an ellipsis. --}}
    <h3 @if ($m) data-m="{{ $m }}-name" @endif title="{{ $product->display_name }}" class="mt-[14px] line-clamp-2 break-words text-[16px] leading-[normal] text-ink sm:text-[20px] lg:mt-[20px] xl:text-[25px] xl:leading-[33px]">
        <a href="{{ $link }}" class="hover:text-brand-600">{{ $product->display_name }}</a>
    </h3>
    <div class="mt-[6px] flex flex-wrap items-baseline gap-x-[20px] gap-y-1 lg:mt-[10px]">
        @if ($product->current_price > 0)
            <span @if ($m) data-m="{{ $m }}-price" data-mt @endif class="text-[18px] font-medium leading-[normal] text-brand-600 xl:text-[25px] xl:leading-[33px]">{{ \App\Models\Product::formatAed($product->current_price) }}@if ($product->has_sale) <span class="ml-1 text-[0.7em] font-light text-muted line-through">{{ \App\Models\Product::formatAed((float) $product->old_price) }}</span>@endif</span>
        @else
            <span class="text-[16px] font-medium leading-[normal] text-muted xl:text-[20px] xl:leading-[26px]">Price on request</span>
        @endif
        <span @if ($m) data-m="{{ $m }}-sku" data-mt @endif title="SKU: {{ $product->sku }}" class="min-w-0 max-w-full truncate text-[14px] leading-[normal] text-ink xl:text-[20px] xl:leading-[26px]"><span class="font-light">SKU:</span> <span class="font-medium">{{ $product->sku }}</span></span>
    </div>
    <a @if ($m) data-m="{{ $m }}-btn" @endif href="{{ route('quote', ['sku' => $product->sku]) }}"
        class="mt-[20px] flex h-[46px] w-full shrink-0 items-center justify-center rounded-[10px] text-[16px] font-medium leading-[normal] transition duration-200 ease-out sm:text-[20px] lg:mt-[40px] lg:h-[60px] xl:text-[28px] border-[1.5px] border-muted bg-white text-ink hover:border-brand-600 hover:bg-brand-600 hover:text-white focus-visible:border-brand-600 focus-visible:bg-brand-600 focus-visible:text-white focus-visible:outline-none xl:leading-[36px]">
        Request a Quote
    </a>
</article>

