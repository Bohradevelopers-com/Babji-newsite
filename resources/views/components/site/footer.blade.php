<footer class="bg-brand-900 text-sm text-white/70">
    <div class="mx-auto grid max-w-[1200px] gap-10 px-4 py-14 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_1.5fr]">
        <div>
            <a href="{{ route('home') }}" aria-label="babji home"><x-site.logo :light="true" class="h-10 w-auto" /></a>
            <p class="mt-4 max-w-xs leading-relaxed">Babji Trading LLC supplies hardware, power tool accessories and furniture fittings to workshops, contractors and retailers across the UAE.</p>
        </div>
        <div>
            <h3 class="mb-4 font-semibold text-white">Company</h3>
            <ul class="space-y-2.5">
                <li><a href="{{ route('about') }}" class="hover:text-white">About</a></li>
                <li><a href="{{ route('brands') }}" class="hover:text-white">Brands</a></li>
                <li><a href="{{ route('trade-accounts') }}" class="hover:text-white">Trade Accounts</a></li>
            </ul>
        </div>
        <div>
            <h3 class="mb-4 font-semibold text-white">Products</h3>
            <ul class="space-y-2.5">
                @forelse ($categories as $category)
                    <li><a href="{{ route('products.index', ['q' => $category->name]) }}" class="hover:text-white">{{ $category->name }}</a></li>
                @empty
                    <li><a href="{{ route('products.index') }}" class="hover:text-white">All products</a></li>
                @endforelse
            </ul>
        </div>
        <div>
            <h3 class="mb-4 font-semibold text-white">Contact</h3>
            <ul class="space-y-3">
                <li class="flex gap-2.5"><svg class="mt-0.5 h-4 w-4 shrink-0 text-brand-200" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.14-7.5 11.25-7.5 11.25S4.5 17.64 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/></svg><span>P.O. Box 27757, 18th Street, Ras Al Khor Industrial Area 2, Al Aweer, Dubai, UAE</span></li>
                <li class="flex gap-2.5"><svg class="mt-0.5 h-4 w-4 shrink-0 text-brand-200" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.28 6.72 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.37c0-.52-.35-.97-.85-1.09l-4.42-1.1a1.13 1.13 0 0 0-1.17.42l-.97 1.29a1.13 1.13 0 0 1-1.21.38 12.04 12.04 0 0 1-7.14-7.14 1.13 1.13 0 0 1 .38-1.21l1.29-.97c.36-.27.52-.73.42-1.17l-1.1-4.42a1.13 1.13 0 0 0-1.09-.85H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z"/></svg><a href="tel:+97142733291" class="hover:text-white">+971 4 273 3291</a></li>
                <li class="flex gap-2.5"><svg class="mt-0.5 h-4 w-4 shrink-0 text-brand-200" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.24a2.25 2.25 0 0 1-1.07 1.92l-7.5 4.61a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.91V6.75"/></svg><a href="mailto:sales@babji.com" class="hover:text-white">sales@babji.com</a></li>
            </ul>
        </div>
    </div>
    <div class="border-t border-white/10">
        <div class="mx-auto flex max-w-[1200px] flex-col gap-2 px-4 py-5 text-xs sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; babji {{ date('Y') }}. All rights reserved</p>
            <p>Babji Trading LLC &middot; Dubai, UAE</p>
        </div>
    </div>
</footer>
