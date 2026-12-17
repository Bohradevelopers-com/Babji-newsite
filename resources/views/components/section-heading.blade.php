@props(['eyebrow', 'title', 'subtitle' => null, 'light' => false, 'center' => true, 'm' => null, 'eyebrowClass' => '', 'headingTag' => 'h2'])
@php
    $tag = in_array($headingTag, ['h1', 'h2', 'h3'], true) ? $headingTag : 'h2';
@endphp
<div {{ $attributes->class([$center ? 'text-center' : '']) }}>
    <p class="text-[18px] leading-[normal] lg:text-[25px] {{ $light ? 'text-brand-100' : 'text-brand-600' }} lg:leading-[33px] {{ $eyebrowClass }}"><span @if ($m) data-m="{{ $m }}-eyebrow" data-mt @endif>{{ $eyebrow }}</span></p>
    <{{ $tag }} class="text-[34px] font-bold leading-[normal] sm:text-[44px] lg:text-[60px] {{ $light ? 'text-white' : 'text-ink' }} lg:leading-[78px]"><span @if ($m) data-m="{{ $m }}-heading" data-mt @endif>{{ $title }}</span></{{ $tag }}>
    @if ($subtitle)
        <p class="mt-[10px] text-[15px] font-light leading-[normal] lg:text-[18px] {{ $light ? 'text-white' : 'text-ink' }} lg:leading-[23px]"><span @if ($m) data-m="{{ $m }}-sub" data-mt @endif>{{ $subtitle }}</span></p>
    @endif
</div>
