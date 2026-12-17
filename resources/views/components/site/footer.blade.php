@use('App\Models\Menu')
@use('App\Support\HomepageContent')
@php
    $c = HomepageContent::get()['footer'];
    $footerItems = Menu::tree('footer-menu');
    // Columns: top-level parents with children. Flat top-level links fall into one untitled column.
    $footerColumns = [];
    foreach ($footerItems as $item) {
        $children = $item->children ?? collect();
        if ($children->isNotEmpty() || $item->type === 'none') {
            $footerColumns[] = (object) [
                'title' => $item->title,
                'links' => $children->map(fn ($child) => (object) [
                    'title' => $child->title,
                    'href' => $child->href ?? null,
                    'opensInNewTab' => (bool) ($child->opensInNewTab ?? false),
                    'type' => $child->type,
                ]),
            ];
            continue;
        }
        if (! isset($footerColumns['_flat'])) {
            $footerColumns['_flat'] = (object) ['title' => null, 'links' => collect()];
        }
        $footerColumns['_flat']->links->push((object) [
            'title' => $item->title,
            'href' => $item->href ?? null,
            'opensInNewTab' => (bool) ($item->opensInNewTab ?? false),
            'type' => $item->type,
        ]);
    }
    $footerColumns = array_values($footerColumns);
@endphp
<footer class="bg-brand-900 text-white">
    <div class="container-site grid gap-10 pb-[40px] pt-[56px] sm:grid-cols-2 lg:grid-cols-[589px_301px_375px_minmax(0,1fr)] lg:gap-0 lg:pt-[78px]">
        <div>
            <a href="{{ url('/') }}" aria-label="babji home" class="block w-fit">
                {{-- The design fills the logo mask (Figma "image 34") with white. --}}
                <span data-m="foot-logo" role="img" aria-label="babji" class="mask-icon block h-[120px] w-[166px] bg-white" style="-webkit-mask-image: url('{{ HomepageContent::url($c['logo']) }}'); mask-image: url('{{ HomepageContent::url($c['logo']) }}');"></span>
            </a>
            <p data-m="foot-blurb" class="mt-[20px] max-w-[409px] text-[17px] font-light leading-[normal] lg:text-[20px] lg:leading-[26px]">{{ $c['blurb'] }}</p>
        </div>
        @foreach ($footerColumns as $column)
            <div>
                @if (filled($column->title))
                    <h3 class="text-[22px] font-medium leading-[normal] lg:text-[25px] lg:leading-[33px]"><span data-m="foot-col-{{ $loop->index }}" data-mt>{{ $column->title }}</span></h3>
                @endif
                <ul class="{{ filled($column->title) ? 'mt-[10px]' : '' }} text-[18px] font-light leading-[40px]">
                    @foreach ($column->links as $link)
                        <li>
                            @if ($link->type === 'none' || ! $link->href)
                                <span @if ($loop->first) data-m="foot-col-{{ $loop->parent->index }}-link" @endif>{{ $link->title }}</span>
                            @else
                                <a @if ($loop->first) data-m="foot-col-{{ $loop->parent->index }}-link" @endif href="{{ $link->href }}" @if ($link->opensInNewTab) target="_blank" rel="noopener" @endif class="hover:text-brand-50 hover:underline">{{ $link->title }}</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
        <div>
            <h3 class="text-[22px] font-medium leading-[normal] lg:text-[25px] lg:leading-[33px]"><span data-m="foot-contact" data-mt>{{ $c['contact_title'] }}</span></h3>
            @if (! empty($c['address_url']))
                <address data-m="foot-address" class="mt-[15px] max-w-[253px] text-[18px] font-light not-italic leading-[23px]">
                    <a href="{{ $c['address_url'] }}" target="_blank" rel="noopener" class="hover:text-brand-50 hover:underline">{{ $c['address'] }}</a>
                </address>
            @else
                <address data-m="foot-address" class="mt-[15px] max-w-[253px] text-[18px] font-light not-italic leading-[23px]">{{ $c['address'] }}</address>
            @endif
            <p class="mt-[10px] text-[18px] font-light leading-[23px]"><a data-m="foot-email" href="mailto:{{ $c['email'] }}" class="hover:underline">{{ $c['email'] }}</a></p>
            <p class="mt-[10px] text-[18px] font-light leading-[23px]"><a data-m="foot-phone" href="tel:{{ preg_replace('/[^\d+]/', '', $c['phone']) }}" class="hover:underline">{{ $c['phone'] }}</a></p>
        </div>
    </div>
    <img data-m="foot-line" src="{{ asset('images/divider-green.svg') }}" alt="" class="block h-[1.5px] w-full">
    <p class="px-5 py-[13px] text-center text-[15px] font-light leading-[normal] lg:text-[18px] lg:leading-[23px]">
        <span data-m="copyright" data-mt>{{ $c['copyright'] }}</span>
        @if (! empty($c['credit_label']))
            <span class="mx-1"></span>
            @if (! empty($c['credit_url']))
                <a href="{{ $c['credit_url'] }}" target="_blank" rel="noopener" class="hover:text-brand-50 hover:underline">{{ $c['credit_label'] }}</a>
            @else
                <span>{{ $c['credit_label'] }}</span>
            @endif
        @endif
    </p>
</footer>
