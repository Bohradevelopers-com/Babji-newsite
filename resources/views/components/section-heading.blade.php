@props(['eyebrow', 'title', 'subtitle' => null, 'light' => false, 'center' => true])
<div {{ $attributes->class([$center ? 'mx-auto max-w-2xl text-center' : '']) }}>
    <p class="text-sm font-semibold {{ $light ? 'text-brand-200' : 'text-brand-600' }}">{{ $eyebrow }}</p>
    <h2 class="mt-2 text-3xl font-extrabold tracking-tight sm:text-4xl {{ $light ? 'text-white' : 'text-gray-900' }}">{{ $title }}</h2>
    @if ($subtitle)
        <p class="mt-3 text-sm leading-relaxed {{ $light ? 'text-white/75' : 'text-gray-500' }}">{{ $subtitle }}</p>
    @endif
</div>
