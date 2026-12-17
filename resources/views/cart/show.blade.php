@extends('layouts.app')

@section('title', $title)

@section('content')
    <section class="container-site pb-[56px] pt-[40px] lg:pb-[100px] lg:pt-[64px]">
        @if ($eyebrow)
            <p class="text-[14px] font-medium uppercase tracking-wide text-brand-600">{{ $eyebrow }}</p>
        @endif
        <h1 class="mt-2 text-[32px] font-medium text-ink lg:text-[48px]">{{ $title }}</h1>
        @if ($intro)
            <p class="mt-4 max-w-3xl text-[17px] font-light text-muted lg:text-[19px]">{{ $intro }}</p>
        @endif

        @if (session('form_status'))
            <p class="mt-6 rounded-[8px] bg-brand-50 px-4 py-3 text-[15px] text-brand-800">{{ session('form_status') }}</p>
        @endif
        @if ($errors->any())
            <div class="mt-6 rounded-[8px] bg-red-50 px-4 py-3 text-[15px] text-red-700">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($lines->isEmpty())
            <div class="mt-10 rounded-[10px] border border-dashed border-muted px-6 py-16 text-center">
                <p class="text-[17px] text-muted">{{ $empty }}</p>
                <a href="{{ route('products.index') }}" class="mt-6 inline-flex h-12 items-center rounded-[10px] bg-brand-600 px-6 text-[16px] font-medium text-white hover:bg-brand-700">Browse products</a>
            </div>
        @else
            <div class="mt-10 overflow-hidden rounded-[10px] border border-muted bg-white">
                <ul class="divide-y divide-muted/40">
                    @foreach ($lines as $line)
                        @php($product = $line['product'])
                        <li class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:p-5">
                            <a href="{{ route('products.show', $product->slug) }}" class="flex min-w-0 flex-1 items-center gap-4">
                                <span class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-[8px] border border-muted bg-gray-50">
                                    @if ($product->image_url)
                                        <img src="{{ $product->image_url }}" alt="{{ $product->display_name }}" class="h-full w-full object-contain p-1">
                                    @else
                                        <i class="fa-regular fa-image text-muted" aria-hidden="true"></i>
                                    @endif
                                </span>
                                <span class="min-w-0">
                                    <span class="block truncate text-[16px] font-medium text-ink">{{ $product->display_name }}</span>
                                    <span class="mt-1 block text-[14px] text-muted">SKU {{ $product->sku }} · {{ \App\Models\Product::formatAed($line['unit_price']) }}</span>
                                </span>
                            </a>
                            <form method="post" action="{{ route('cart.update', $product) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PUT')
                                <label class="sr-only" for="qty-{{ $product->id }}">Quantity</label>
                                <input
                                    id="qty-{{ $product->id }}"
                                    type="number"
                                    name="qty"
                                    min="0"
                                    max="999"
                                    value="{{ $line['qty'] }}"
                                    class="h-11 w-20 rounded-[10px] border border-muted px-3 text-center focus:border-brand-600 focus:outline-none"
                                    onchange="this.form.requestSubmit()"
                                >
                            </form>
                            <p class="text-[16px] font-medium text-ink sm:w-28 sm:text-right">{{ \App\Models\Product::formatAed($line['line_total']) }}</p>
                            <form method="post" action="{{ route('cart.destroy', $product) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-[14px] text-muted underline hover:text-red-600">Remove</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
                <div class="flex flex-col gap-4 border-t border-muted/40 bg-gray-50 px-5 py-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="space-y-1 text-[15px] text-ink">
                        <p>Subtotal: <span class="font-medium">{{ \App\Models\Product::formatAed($subtotal) }}</span></p>
                        @if (($vat ?? 0) > 0)
                            <p>VAT ({{ rtrim(rtrim(number_format(\App\Support\SiteContent::vatPercent(), 2), '0'), '.') }}%): <span class="font-medium">{{ \App\Models\Product::formatAed($vat) }}</span></p>
                        @else
                            <p class="text-muted">VAT: not applied at checkout (prices shown as entered in the catalogue).</p>
                        @endif
                        <p>Delivery: <span class="font-medium">{{ ($delivery ?? 0) > 0 ? \App\Models\Product::formatAed($delivery) : 'Free / arranged with sales' }}</span></p>
                        <p class="text-[18px] font-medium">Total: <span class="text-brand-600">{{ \App\Models\Product::formatAed($total ?? $subtotal) }}</span></p>
                    </div>
                    <a href="{{ route('checkout') }}" class="inline-flex h-12 items-center justify-center rounded-[10px] bg-brand-600 px-6 text-[16px] font-medium text-white hover:bg-brand-700">Proceed to checkout</a>
                </div>
            </div>
        @endif
    </section>
@endsection
