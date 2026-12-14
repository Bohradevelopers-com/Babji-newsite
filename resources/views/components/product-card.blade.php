@props(['product', 'primary' => false])
@php($link = route('products.index', ['q' => $product->sku]))
<article class="group flex h-full flex-col">
    <a href="{{ $link }}" class="block aspect-square overflow-hidden rounded-xl border border-gray-200 bg-white transition group-hover:border-brand-200 group-hover:shadow-md">
        @if ($product->image_url)
            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy" class="h-full w-full object-contain p-4 transition duration-300 group-hover:scale-105">
        @else
            <div class="flex h-full w-full flex-col items-center justify-center gap-2 bg-gray-50 text-gray-300">
                <svg class="h-12 w-12" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.16-5.16a2.25 2.25 0 0 1 3.18 0l5.16 5.16m-1.5-1.5 1.41-1.41a2.25 2.25 0 0 1 3.18 0l2.91 2.91M3.75 21h16.5A1.5 1.5 0 0 0 21.75 19.5V4.5A1.5 1.5 0 0 0 20.25 3H3.75A1.5 1.5 0 0 0 2.25 4.5v15A1.5 1.5 0 0 0 3.75 21Zm10.5-13.5h.01v.01h-.01V7.5Zm.38 0a.38.38 0 1 1-.75 0 .38.38 0 0 1 .75 0Z"/></svg>
                <span class="text-xs text-gray-400">Image coming soon</span>
            </div>
        @endif
    </a>
    <h3 class="mt-3 line-clamp-2 min-h-10 text-sm font-semibold leading-5 text-gray-900">
        <a href="{{ $link }}" class="hover:text-brand-600">{{ $product->name }}</a>
    </h3>
    <div class="mt-1.5 flex flex-wrap items-baseline gap-x-2">
        @if ($product->current_price > 0)
            <span class="font-bold text-brand-600">{{ \App\Models\Product::formatAed($product->current_price) }}</span>
            @if ($product->has_sale)
                <span class="text-xs text-gray-400 line-through">{{ \App\Models\Product::formatAed((float) $product->price) }}</span>
            @endif
        @else
            <span class="text-sm font-semibold text-gray-500">Price on request</span>
        @endif
    </div>
    <p class="mt-1 text-xs text-gray-400">SKU: {{ $product->sku }}</p>
    <div class="mt-auto pt-3">
        <a href="{{ route('quote', ['sku' => $product->sku]) }}"
            class="flex h-10 w-full items-center justify-center rounded-lg text-sm font-semibold transition {{ $primary ? 'bg-brand-600 text-white hover:bg-brand-700' : 'border border-gray-300 text-gray-700 hover:border-brand-600 hover:text-brand-600' }}">
            Request a Quote
        </a>
    </div>
</article>
