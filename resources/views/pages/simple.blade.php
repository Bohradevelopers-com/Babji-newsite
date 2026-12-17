@extends('layouts.app')

@section('title', $title)

@section('content')
    <section class="container-site py-20 text-center lg:py-28">
        @if (! empty($eyebrow))
            <p class="text-[14px] font-medium uppercase tracking-wide text-brand-600">{{ $eyebrow }}</p>
        @endif
        <h1 class="mt-2 text-[32px] font-medium text-ink lg:text-[48px]">{{ $title }}</h1>
        @if (! empty($intro))
            <p class="mx-auto mt-4 max-w-xl text-[17px] font-light leading-relaxed text-muted lg:text-[19px]">{{ $intro }}</p>
        @endif
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            @forelse ($actions ?? [] as $action)
                <a href="{{ $action['url'] }}"
                    class="inline-flex h-12 items-center rounded-[10px] px-6 text-[16px] font-medium {{ ! empty($action['primary']) ? 'bg-brand-600 text-white hover:bg-brand-700' : 'border border-muted text-ink hover:border-brand-600 hover:text-brand-600' }}">
                    {{ $action['label'] }}
                </a>
            @empty
                <a href="{{ route('products.index') }}" class="inline-flex h-12 items-center rounded-[10px] bg-brand-600 px-6 text-[16px] font-medium text-white hover:bg-brand-700">Browse products</a>
                <a href="{{ route('contact') }}" class="inline-flex h-12 items-center rounded-[10px] border border-muted px-6 text-[16px] font-medium text-ink hover:border-brand-600 hover:text-brand-600">Contact us</a>
            @endforelse
        </div>
    </section>
@endsection
