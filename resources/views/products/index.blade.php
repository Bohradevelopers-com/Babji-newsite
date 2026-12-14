@extends('layouts.app')

@section('title', $q !== '' ? 'Search: '.$q : 'Products')

@section('content')
    <section class="border-b border-gray-100 bg-brand-50">
        <div class="mx-auto max-w-[1200px] px-4 py-10">
            <p class="text-sm font-semibold text-brand-600">Catalogue</p>
            <h1 class="mt-1 text-3xl font-extrabold tracking-tight text-gray-900">
                @if ($q !== '') Results for &ldquo;{{ $q }}&rdquo; @else All products @endif
            </h1>
            <p class="mt-2 text-sm text-gray-500">{{ number_format($products->total()) }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}</p>
            <form action="{{ route('products.index') }}" method="get" class="mt-6 flex max-w-xl gap-2">
                <label for="catalogue-search" class="sr-only">Search products</label>
                <input id="catalogue-search" name="q" type="search" value="{{ $q }}" placeholder="Search by product name or SKU"
                    class="h-11 flex-1 rounded-full border border-gray-200 bg-white px-5 text-sm focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10">
                <button type="submit" class="h-11 rounded-full bg-brand-600 px-6 text-sm font-semibold text-white hover:bg-brand-700">Search</button>
            </form>
        </div>
    </section>

    <section class="mx-auto max-w-[1200px] px-4 py-12">
        @if ($products->isEmpty())
            <div class="rounded-2xl border border-dashed border-gray-300 p-12 text-center">
                <p class="font-semibold text-gray-900">No products match &ldquo;{{ $q }}&rdquo;.</p>
                <p class="mt-1 text-sm text-gray-500">Try another name or SKU, or <a href="{{ route('quote') }}" class="font-semibold text-brand-600 hover:underline">ask us for a quote</a>.</p>
            </div>
        @else
            <div class="grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 md:grid-cols-3 lg:grid-cols-4">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
            <div class="mt-12">
                {{ $products->links() }}
            </div>
        @endif
    </section>
@endsection
