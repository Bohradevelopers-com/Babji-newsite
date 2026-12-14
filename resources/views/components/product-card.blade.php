@props(['product', 'primary' => false, 'm' => null])
@php($link = route('products.index', ['q' => $product->sku]))
{{-- Fixed height (483px at desktop, as in Figma) so product data never changes the row height. --}}
<article class="flex flex-col overflow-hidden lg:h-[483px]">
    <a @if ($m) data-m="{{ $m }}-img" @endif href="{{ $link }}" class="block aspect-[340/250] shrink-0 overflow-hidden rounded-[10px] border border-muted bg-white transition hover:border-brand-600">
        @if ($product->image_url)
            <img src="{{ $product->image_url }}" alt="{{ $product->display_name }}" loading="lazy" class="h-full w-full object-contain p-[10px]">
        @else
            <div class="flex h-full w-full flex-col items-center justify-center gap-2 bg-gray-50 text-gray-300">
                <svg class="h-12 w-12" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.16-5.16a2.25 2.25 0 0 1 3.18 0l5.16 5.16m-1.5-1.5 1.41-1.41a2.25 2.25 0 0 1 3.18 0l2.91 2.91M3.75 21h16.5A1.5 1.5 0 0 0 21.75 19.5V4.5A1.5 1.5 0 0 0 20.25 3H3.75A1.5 1.5 0 0 0 2.25 4.5v15A1.5 1.5 0 0 0 3.75 21Z"/></svg>
                <span class="text-xs text-gray-400">Image coming soon</span>
            </div>
        @endif
    </a>
    <h3 @if ($m) data-m="{{ $m }}-name" @endif class="mt-[14px] line-clamp-2 text-[16px] leading-[normal] text-ink sm:text-[20px] lg:mt-[20px] xl:text-[25px] xl:leading-[33px]">
        <a href="{{ $link }}" class="hover:text-brand-600">{{ $product->display_name }}</a>
    </h3>
    <div class="mt-[6px] flex flex-wrap items-baseline gap-x-[20px] gap-y-1 lg:mt-[10px]">
        @if ($product->current_price > 0)
            <span @if ($m) data-m="{{ $m }}-price" data-mt @endif class="text-[18px] font-medium leading-[normal] text-brand-600 xl:text-[25px] xl:leading-[33px]">{{ \App\Models\Product::formatAed($product->current_price) }}@if ($product->has_sale) <span class="ml-1 text-[0.7em] font-light text-muted line-through">{{ \App\Models\Product::formatAed((float) $product->price) }}</span>@endif</span>
        @else
            <span class="text-[16px] font-medium leading-[normal] text-muted xl:text-[20px] xl:leading-[26px]">Price on request</span>
        @endif
        <span @if ($m) data-m="{{ $m }}-sku" data-mt @endif class="text-[14px] leading-[normal] text-ink xl:text-[20px] xl:leading-[26px]"><span class="font-light">SKU:</span> <span class="font-medium">{{ $product->sku }}</span></span>
    </div>
    <a @if ($m) data-m="{{ $m }}-btn" @endif href="{{ route('quote', ['sku' => $product->sku]) }}"
        class="mt-[20px] flex h-[46px] w-full shrink-0 items-center justify-center rounded-[10px] text-[16px] font-medium leading-[normal] transition sm:text-[20px] lg:mt-[40px] lg:h-[60px] xl:text-[28px] {{ $primary ? 'bg-brand-600 text-white hover:bg-brand-700' : 'border-[1.5px] border-brand-600 text-ink hover:bg-brand-600 hover:text-white' }} xl:leading-[36px]">
        Request a Quote
    </a>
</article>
