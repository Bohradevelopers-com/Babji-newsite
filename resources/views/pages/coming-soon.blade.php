@extends('layouts.app')

@section('title', $title)

@section('content')
    <section class="mx-auto max-w-[1200px] px-4 py-24 text-center">
        <p class="text-sm font-semibold text-brand-600">Coming soon</p>
        <h1 class="mt-2 text-4xl font-extrabold tracking-tight text-gray-900">{{ $title }}</h1>
        <p class="mx-auto mt-4 max-w-md text-gray-500">We're building this page for the new babji.com. Meanwhile, browse the catalogue or contact us at <a href="mailto:sales@babji.com" class="font-semibold text-brand-600 hover:underline">sales@babji.com</a>.</p>
        <div class="mt-8 flex justify-center gap-3">
            <a href="{{ route('products.index') }}" class="inline-flex h-11 items-center rounded-full bg-brand-600 px-6 text-sm font-semibold text-white hover:bg-brand-700">Browse products</a>
            <a href="{{ route('home') }}" class="inline-flex h-11 items-center rounded-full border border-gray-300 px-6 text-sm font-semibold text-gray-700 hover:border-brand-600 hover:text-brand-600">Back to home</a>
        </div>
    </section>
@endsection
