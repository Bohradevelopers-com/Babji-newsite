@props(['light' => false])
@if (file_exists(public_path('images/logo.svg')))
    <img src="{{ asset('images/logo.svg') }}" alt="babji" {{ $attributes }}>
@else
    {{-- Placeholder logo: save the real logo as public/images/logo.svg and it replaces this automatically. --}}
    <svg viewBox="0 0 136 44" role="img" aria-label="babji" xmlns="http://www.w3.org/2000/svg" {{ $attributes }}>
        <text x="0" y="35" font-family="Inter, Arial, sans-serif" font-size="40" font-weight="800" letter-spacing="-1.5" fill="{{ $light ? '#ffffff' : '#16a34a' }}">babji</text>
        <path d="M118 3l2.4 6.1 6.1 2.4-6.1 2.4L118 20l-2.4-6.1-6.1-2.4 6.1-2.4z" fill="{{ $light ? '#86efac' : '#16a34a' }}"/>
        <path d="M129 17l1.2 2.8 2.8 1.2-2.8 1.2-1.2 2.8-1.2-2.8-2.8-1.2 2.8-1.2z" fill="{{ $light ? '#86efac' : '#22b357' }}"/>
    </svg>
@endif
