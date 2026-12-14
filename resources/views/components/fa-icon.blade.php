@props(['icon' => null, 'fallback' => ''])
@php
    // Only Font Awesome class lists are rendered; legacy image paths or empty values use the fallback.
    $faClasses = \App\Support\HomepageContent::iconClass($icon, $fallback);
@endphp
@if ($faClasses !== '')
    <i {{ $attributes->class([$faClasses, 'fa-fit']) }} aria-hidden="true"></i>
@endif
