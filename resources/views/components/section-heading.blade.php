@props(['eyebrow', 'title', 'subtitle' => null, 'light' => false, 'center' => true])
<div {{ $attributes->class([$center ? 'text-center' : '']) }}>
    <p class="text-[18px] leading-[normal] lg:text-[25px] {{ $light ? 'text-brand-100' : 'text-brand-600' }}">{{ $eyebrow }}</p>
    <h2 class="text-[34px] font-bold leading-[normal] sm:text-[44px] lg:text-[60px] {{ $light ? 'text-white' : 'text-ink' }}">{{ $title }}</h2>
    @if ($subtitle)
        <p class="mt-[10px] text-[15px] font-light leading-[normal] lg:text-[18px] {{ $light ? 'text-white' : 'text-ink' }}">{{ $subtitle }}</p>
    @endif
</div>
