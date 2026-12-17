@extends('layouts.app')

@php($c = $site['catalogue_request'] ?? [])

@section('title', $c['heading'] ?? 'Catalogue')

@section('content')
    <section class="container-site py-16 lg:py-24">
        <div class="mx-auto max-w-[560px]">
            @if (! empty($c['eyebrow']))
                <p class="text-[14px] font-medium uppercase tracking-wide text-brand-600">{{ $c['eyebrow'] }}</p>
            @endif
            <h1 class="mt-2 text-[32px] font-medium text-ink lg:text-[42px]">{{ $c['heading'] ?? 'Request our catalogue' }}</h1>
            <p class="mt-4 text-[17px] font-light leading-relaxed text-muted lg:text-[19px]">{{ $c['intro'] ?? '' }}</p>

            @if (session('form_status'))
                <p class="mt-6 rounded-[10px] border border-brand-200 bg-brand-50 px-4 py-3 text-[16px] text-brand-800">{{ session('form_status') }}</p>
            @endif

            <form action="{{ route('catalogue.request') }}" method="post" class="mt-8 space-y-4">
                @csrf
                <div>
                    <label for="catalogue-name" class="block text-[15px] font-medium text-ink">Name <span class="font-light text-muted">(optional)</span></label>
                    <input id="catalogue-name" name="name" type="text" value="{{ old('name') }}" maxlength="120"
                        class="mt-2 h-12 w-full rounded-[10px] border border-muted bg-white px-4 text-[16px] text-ink focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/15">
                    @error('name') <p class="mt-1 text-[14px] text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="catalogue-email" class="block text-[15px] font-medium text-ink">Email</label>
                    <input id="catalogue-email" name="email" type="email" required value="{{ old('email') }}" maxlength="255"
                        class="mt-2 h-12 w-full rounded-[10px] border border-muted bg-white px-4 text-[16px] text-ink focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/15"
                        placeholder="you@company.com">
                    @error('email') <p class="mt-1 text-[14px] text-red-600">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="inline-flex h-12 items-center rounded-[10px] bg-brand-600 px-6 text-[16px] font-medium text-white transition hover:bg-brand-700">
                    {{ $c['button_text'] ?? 'Send catalogue' }}
                </button>
            </form>

            <p class="mt-8 text-[15px] text-muted">
                Prefer browsing online?
                <a href="{{ route('products.index') }}" class="font-medium text-brand-600 hover:underline">View all products</a>
            </p>
        </div>
    </section>
@endsection
