@php
    $productLinks = [
        ['label' => 'Hinges and slides', 'q' => 'hinge'],
        ['label' => 'Fasteners and fixings', 'q' => 'screw'],
        ['label' => 'Edge banding and seals', 'q' => 'edge'],
        ['label' => 'Cutting and drilling', 'q' => 'drill'],
        ['label' => 'View all categories', 'q' => null],
    ];
@endphp
<footer class="bg-brand-900 text-white">
    <div class="container-site grid gap-10 pb-[40px] pt-[56px] sm:grid-cols-2 lg:grid-cols-[589px_301px_375px_minmax(0,1fr)] lg:gap-0 lg:pt-[78px]">
        <div>
            <a href="{{ route('home') }}" aria-label="babji home" class="inline-block"><x-site.logo :light="true" class="h-[120px] w-[166px]" /></a>
            <p class="mt-[20px] max-w-[409px] text-[17px] font-light leading-[normal] lg:text-[20px]">Furniture fittings and woodworking hardware for trade buyers in the UAE and export markets.</p>
        </div>
        <div>
            <h3 class="text-[22px] font-medium leading-[normal] lg:text-[25px]">Company</h3>
            <ul class="mt-[10px] text-[18px] font-light leading-[40px]">
                <li><a href="{{ route('about') }}" class="hover:text-brand-50 hover:underline">About Babji</a></li>
                <li><a href="{{ route('brands') }}" class="hover:text-brand-50 hover:underline">Brands</a></li>
                <li><a href="{{ route('trade-accounts') }}" class="hover:text-brand-50 hover:underline">Trade Account</a></li>
            </ul>
        </div>
        <div>
            <h3 class="text-[22px] font-medium leading-[normal] lg:text-[25px]">Products</h3>
            <ul class="mt-[10px] text-[18px] font-light leading-[40px]">
                @foreach ($productLinks as $link)
                    <li><a href="{{ $link['q'] ? route('products.index', ['q' => $link['q']]) : route('products.index') }}" class="hover:text-brand-50 hover:underline">{{ $link['label'] }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <h3 class="text-[22px] font-medium leading-[normal] lg:text-[25px]">Contact</h3>
            <address class="mt-[15px] max-w-[253px] text-[18px] font-light not-italic leading-[normal]">P.O.Box 27757, 18th Street, Ras al Khor Industrial Area 2, Al Aweer, Dubai, UAE.</address>
            <p class="mt-[10px] text-[18px] font-light leading-[normal]"><a href="mailto:sales@babji.com" class="hover:underline">sales@babji.com</a></p>
            <p class="mt-[10px] text-[18px] font-light leading-[normal]"><a href="tel:+97142733291" class="hover:underline">+971 4 2733291</a></p>
        </div>
    </div>
    <img src="{{ asset('images/divider-green.svg') }}" alt="" class="block h-[1.5px] w-full">
    <p class="px-5 py-[13px] text-center text-[15px] font-light leading-[normal] lg:text-[18px]">&copy; babji {{ date('Y') }} - All rights reserved Site by: Bohradevelopers</p>
</footer>
