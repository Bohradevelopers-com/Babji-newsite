@props(['page'])
@if (filled($page->meta_keywords ?? null))
    <meta name="keywords" content="{{ $page->meta_keywords }}">
@endif
@if (filled($page->custom_css ?? null))
    <style>{!! $page->custom_css !!}</style>
@endif
