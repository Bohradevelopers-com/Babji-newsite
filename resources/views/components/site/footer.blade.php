@use('App\Support\HomepageContent')
@php($c = HomepageContent::get()['footer'])
<footer class="bg-brand-900 text-white">
    <div class="container-site grid gap-10 pb-[40px] pt-[56px] sm:grid-cols-2 lg:grid-cols-[589px_301px_375px_minmax(0,1fr)] lg:gap-0 lg:pt-[78px]">
        <div>
            <a href="{{ url('/') }}" aria-label="babji home" class="block w-fit">
                {{-- The design fills the logo mask (Figma "image 34") with white. --}}
                <span data-m="foot-logo" role="img" aria-label="babji" class="mask-icon block h-[120px] w-[166px] bg-white" style="-webkit-mask-image: url('{{ HomepageContent::url($c['logo']) }}'); mask-image: url('{{ HomepageContent::url($c['logo']) }}');"></span>
            </a>
            <p data-m="foot-blurb" class="mt-[20px] max-w-[409px] text-[17px] font-light leading-[normal] lg:text-[20px] lg:leading-[26px]">{{ $c['blurb'] }}</p>
        </div>
        @foreach ($c['columns'] as $column)
            <div>
                <h3 class="text-[22px] font-medium leading-[normal] lg:text-[25px] lg:leading-[33px]"><span data-m="foot-col-{{ $loop->index }}" data-mt>{{ $column['title'] }}</span></h3>
                <ul class="mt-[10px] text-[18px] font-light leading-[40px]">
                    @foreach ($column['links'] as $link)
                        <li><a @if ($loop->first) data-m="foot-col-{{ $loop->parent->index }}-link" @endif href="{{ url($link['url']) }}" class="hover:text-brand-50 hover:underline">{{ $link['label'] }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endforeach
        <div>
            <h3 class="text-[22px] font-medium leading-[normal] lg:text-[25px] lg:leading-[33px]"><span data-m="foot-contact" data-mt>{{ $c['contact_title'] }}</span></h3>
            <address data-m="foot-address" class="mt-[15px] max-w-[253px] text-[18px] font-light not-italic leading-[23px]">{{ $c['address'] }}</address>
            <p class="mt-[10px] text-[18px] font-light leading-[23px]"><a data-m="foot-email" href="mailto:{{ $c['email'] }}" class="hover:underline">{{ $c['email'] }}</a></p>
            <p class="mt-[10px] text-[18px] font-light leading-[23px]"><a data-m="foot-phone" href="tel:{{ preg_replace('/[^\d+]/', '', $c['phone']) }}" class="hover:underline">{{ $c['phone'] }}</a></p>
        </div>
    </div>
    <img data-m="foot-line" src="{{ asset('images/divider-green.svg') }}" alt="" class="block h-[1.5px] w-full">
    <p class="px-5 py-[13px] text-center text-[15px] font-light leading-[normal] lg:text-[18px] lg:leading-[23px]"><span data-m="copyright" data-mt>{{ $c['copyright'] }}</span></p>
</footer>
