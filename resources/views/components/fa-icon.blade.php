@props(['icon' => null, 'fallback' => ''])
@php
    // Only Font Awesome class lists are rendered; legacy image paths or empty values use the fallback.
    $faClasses = \App\Support\HomepageContent::iconClass($icon, $fallback);
    // Shown in the outline style when the free set has one, to match the design's thin icons.
    $faClasses = \App\Support\HomepageContent::outlineIconClass($faClasses);
@endphp
@if ($faClasses !== '')
    <i {{ $attributes->class([$faClasses, 'fa-fit']) }} aria-hidden="true"></i>
@endif
