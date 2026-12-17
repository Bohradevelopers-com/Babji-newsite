@props(['page'])
@if (filled($page->custom_js ?? null))
    <script>{!! $page->custom_js !!}</script>
@endif
