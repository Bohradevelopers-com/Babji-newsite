@extends('layouts.app')

@section('title', 'Wishlist')

@section('content')
    <section class="container-site pb-[56px] pt-[40px] lg:pb-[100px] lg:pt-[64px]" x-data="wishlistPage()" x-init="load()">
        <p class="text-[14px] font-medium uppercase tracking-wide text-brand-600">Account</p>
        <h1 class="mt-2 text-[32px] font-medium text-ink lg:text-[40px]">Wishlist</h1>
        <p class="mt-3 max-w-2xl text-[16px] font-light text-muted lg:text-[18px]">Saved products are stored in this browser (same list as the public wishlist). They are not synced to your account yet — request a quote when you are ready.</p>

        <div class="mt-10 flex flex-col gap-8 lg:flex-row lg:gap-12">
            @include('account._nav')

            <div class="min-w-0 flex-1">
                <template x-if="items.length === 0">
                    <div class="rounded-[10px] border border-dashed border-muted px-6 py-16 text-center">
                        <p class="text-[17px] text-muted" x-text="emptyText"></p>
                        <a href="{{ route('products.index') }}" class="mt-6 inline-flex h-12 items-center rounded-[10px] bg-brand-600 px-6 text-[16px] font-medium text-white hover:bg-brand-700">Browse products</a>
                    </div>
                </template>

                <ul class="divide-y divide-muted/40 rounded-[10px] border border-muted bg-white" x-show="items.length > 0" x-cloak>
                    <template x-for="item in items" :key="item.id">
                        <li class="flex flex-wrap items-center gap-4 p-4 sm:flex-nowrap">
                            <a :href="item.url" class="block size-20 shrink-0 overflow-hidden rounded-[8px] border border-muted bg-white">
                                <img x-show="item.image" :src="item.image" alt="" class="h-full w-full object-contain p-1">
                            </a>
                            <div class="min-w-0 flex-1">
                                <a :href="item.url" class="block text-[17px] font-medium text-ink hover:text-brand-600" x-text="item.name"></a>
                                <p class="text-[14px] text-muted">SKU: <span x-text="item.sku"></span></p>
                            </div>
                            <button type="button" class="text-[14px] font-medium text-muted hover:text-red-600" x-on:click="remove(item.id)">Remove</button>
                        </li>
                    </template>
                </ul>

                <div class="mt-6" x-show="items.length > 0" x-cloak>
                    <a :href="quoteUrl()" class="inline-flex h-12 items-center rounded-[10px] bg-brand-600 px-6 text-[16px] font-medium text-white hover:bg-brand-700">Request a quote</a>
                </div>
            </div>
        </div>
    </section>

    <script>
        function wishlistPage() {
            return {
                items: [],
                emptyText: 'No saved products yet. Browse the catalogue and tap Save on a product.',
                load() {
                    try { this.items = JSON.parse(localStorage.getItem('babji_wishlist') || '[]'); }
                    catch (e) { this.items = []; }
                },
                remove(id) {
                    this.items = this.items.filter(i => String(i.id) !== String(id));
                    localStorage.setItem('babji_wishlist', JSON.stringify(this.items));
                    window.dispatchEvent(new Event('babji-wishlist-changed'));
                },
                quoteUrl() {
                    const skus = this.items.map(i => i.sku).filter(Boolean).join(', ');
                    const base = @json(route('quote'));
                    return skus ? `${base}?sku=${encodeURIComponent(skus)}` : base;
                }
            }
        }
    </script>
@endsection
