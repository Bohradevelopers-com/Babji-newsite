@props(['light' => false])
@if ($light)
    {{-- Footer logo: the design fills the logo mask (Figma "image 34") with white. --}}
    <span role="img" aria-label="babji" {{ $attributes->class(['mask-icon block bg-white']) }} style="-webkit-mask-image: url('{{ asset('images/logo-footer-mask.png') }}'); mask-image: url('{{ asset('images/logo-footer-mask.png') }}');"></span>
@else
    <img src="{{ asset('images/logo.png') }}" alt="babji" {{ $attributes }}>
@endif
