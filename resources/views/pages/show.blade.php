@extends('layouts.app')

@section('title', $page->meta_title ?: $page->title)
@section('description', $page->meta_description ?: \Illuminate\Support\Str::limit(strip_tags((string) $page->content), 160))
@section('page_head')
    <x-page-assets :page="$page" />
@endsection
@section('page_foot')
    <x-page-scripts :page="$page" />
@endsection

@section('content')
    <section class="container-site pb-[56px] pt-[40px] lg:pb-[100px] lg:pt-[64px]">
        @if ($page->eyebrow)
            <p class="text-[14px] font-medium uppercase tracking-wide text-brand-600 lg:text-[16px]">{{ $page->eyebrow }}</p>
        @endif
        <h1 class="mt-2 text-[32px] font-medium leading-tight text-ink lg:text-[48px]">{{ $page->title }}</h1>
        @if ($page->hero_image_url)
            <img src="{{ $page->hero_image_url }}" alt="" class="mt-8 max-h-[420px] w-full rounded-[10px] object-cover">
        @endif
        <div class="prose-product mt-8 max-w-3xl text-[17px] leading-relaxed text-ink lg:text-[19px]">
            {!! $page->content !!}
        </div>
    </section>
@endsection
