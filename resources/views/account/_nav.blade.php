@php
    $links = [
        ['label' => 'Overview', 'route' => 'account.show', 'match' => 'account.show'],
        ['label' => 'Edit profile', 'route' => 'account.edit', 'match' => 'account.edit'],
        ['label' => 'Wishlist', 'route' => 'account.wishlist', 'match' => 'account.wishlist'],
        ['label' => 'Orders & enquiries', 'route' => 'account.purchases', 'match' => 'account.purchases'],
    ];
@endphp
<aside class="lg:w-[240px] lg:shrink-0">
    <nav class="rounded-[10px] border border-muted bg-white p-2" aria-label="Account">
        <ul class="space-y-0.5">
            @foreach ($links as $link)
                @php($active = request()->routeIs($link['match']))
                <li>
                    <a href="{{ route($link['route']) }}"
                        class="block rounded-[8px] px-4 py-2.5 text-[15px] font-medium transition {{ $active ? 'bg-brand-50 text-brand-700' : 'text-ink hover:bg-gray-50 hover:text-brand-600' }}"
                        @if ($active) aria-current="page" @endif>
                        {{ $link['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>
        <form method="post" action="{{ route('logout') }}" class="mt-2 border-t border-muted/40 pt-2">
            @csrf
            <button type="submit" class="block w-full rounded-[8px] px-4 py-2.5 text-left text-[15px] font-medium text-muted transition hover:bg-gray-50 hover:text-red-600">
                Logout
            </button>
        </form>
    </nav>
</aside>
