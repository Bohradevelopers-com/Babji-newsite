@extends('layouts.app')

@php
    $copy = $site['contact'] ?? [];
    $title = $page->title ?: ($copy['heading'] ?? 'Contact us');
@endphp

@section('title', $page->meta_title ?: $title)
@section('description', $page->meta_description ?: ($copy['intro'] ?? ''))
@section('page_head')
    <x-page-assets :page="$page" />
@endsection
@section('page_foot')
    <x-page-scripts :page="$page" />
@endsection

@section('content')
    <section class="container-site pb-[56px] pt-[40px] lg:pb-[100px] lg:pt-[64px]">
        <div class="grid gap-12 lg:grid-cols-2 lg:gap-16">
            <div>
                <p class="text-[14px] font-medium uppercase tracking-wide text-brand-600">{{ $page->eyebrow ?: ($copy['eyebrow'] ?? 'Get in touch') }}</p>
                <h1 class="mt-2 text-[32px] font-medium text-ink lg:text-[48px]">{{ $title }}</h1>
                <p class="mt-4 text-[17px] font-light leading-relaxed text-muted lg:text-[19px]">{{ $copy['intro'] ?? '' }}</p>
                @if ($page->content)
                    <div class="prose-product mt-6 text-[16px] leading-relaxed text-ink">{!! $page->content !!}</div>
                @endif
                @php($footer = \App\Support\HomepageContent::get()['footer'])
                <ul class="mt-8 space-y-3 text-[16px] text-ink lg:text-[18px]">
                    <li class="flex gap-3"><i class="fa-solid fa-location-dot mt-1 text-brand-600" aria-hidden="true"></i><span>{{ $footer['address'] }}</span></li>
                    <li class="flex gap-3"><i class="fa-solid fa-envelope mt-1 text-brand-600" aria-hidden="true"></i><a href="mailto:{{ $footer['email'] }}" class="hover:text-brand-600">{{ $footer['email'] }}</a></li>
                    <li class="flex gap-3"><i class="fa-solid fa-phone mt-1 text-brand-600" aria-hidden="true"></i><a href="tel:{{ preg_replace('/[^\d+]/', '', $footer['phone']) }}" class="hover:text-brand-600">{{ $footer['phone'] }}</a></li>
                </ul>
            </div>
            <div class="rounded-[10px] border border-muted bg-white p-6 lg:p-8">
                @if (session('form_status'))
                    <p class="mb-4 rounded-[8px] bg-brand-50 px-4 py-3 text-[15px] text-brand-800">{{ session('form_status') }}</p>
                @endif
                <form method="post" action="{{ route('contact.submit') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="mb-1 block text-[14px] font-medium" for="name">Name</label>
                        <input id="name" name="name" value="{{ old('name') }}" required class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                        @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-[14px] font-medium" for="email">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                        @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-[14px] font-medium" for="phone">Phone</label>
                            <input id="phone" name="phone" value="{{ old('phone') }}" class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                        </div>
                        <div>
                            <label class="mb-1 block text-[14px] font-medium" for="company">Company</label>
                            <input id="company" name="company" value="{{ old('company') }}" class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-[14px] font-medium" for="message">Message</label>
                        <textarea id="message" name="message" rows="5" required class="w-full rounded-[10px] border border-muted px-4 py-3 focus:border-brand-600 focus:outline-none">{{ old('message') }}</textarea>
                        @error('message') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="inline-flex h-12 w-full items-center justify-center rounded-[10px] bg-brand-600 text-[16px] font-medium text-white hover:bg-brand-700">Send message</button>
                </form>
            </div>
        </div>
    </section>
@endsection
