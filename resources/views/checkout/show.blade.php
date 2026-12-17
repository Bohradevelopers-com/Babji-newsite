@extends('layouts.app')

@section('title', $title)

@section('content')
    <section class="container-site pb-[56px] pt-[40px] lg:pb-[100px] lg:pt-[64px]">
        @if ($eyebrow)
            <p class="text-[14px] font-medium uppercase tracking-wide text-brand-600">{{ $eyebrow }}</p>
        @endif
        <h1 class="mt-2 text-[32px] font-medium text-ink lg:text-[48px]">{{ $title }}</h1>
        @if ($intro)
            <p class="mt-4 max-w-3xl text-[17px] font-light text-muted lg:text-[19px]">{{ $intro }}</p>
        @endif

        <div class="mt-10 grid gap-8 lg:grid-cols-[1.2fr_0.8fr]">
            <div class="rounded-[10px] border border-muted bg-white p-6 lg:p-8">
                @if ($methods === [])
                    <p class="rounded-[8px] bg-amber-50 px-4 py-3 text-[15px] text-amber-900">No payment methods are enabled. Ask the team to turn on COD or bank transfer in Site settings.</p>
                @else
                    <form method="post" action="{{ route('checkout.store') }}" class="space-y-4" x-data="{ method: '{{ old('payment_method', array_key_first($methods)) }}', country: '{{ old('country', 'United Arab Emirates') }}' }">
                        @csrf
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-[14px] font-medium" for="name">Name</label>
                                <input id="name" name="name" value="{{ old('name', $customer?->name) }}" required autocomplete="name" class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                                @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="mb-1 block text-[14px] font-medium" for="email">Email</label>
                                <input id="email" type="email" name="email" value="{{ old('email', $customer?->email) }}" required autocomplete="email" class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                                @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="mb-1 block text-[14px] font-medium" for="phone">Phone</label>
                                <input id="phone" name="phone" value="{{ old('phone', $customer?->phone) }}" required autocomplete="tel" inputmode="tel" class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                                @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="mb-1 block text-[14px] font-medium" for="company">Company</label>
                                <input id="company" name="company" value="{{ old('company', $customer?->company) }}" autocomplete="organization" class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-[14px] font-medium" for="address_line1">Address</label>
                            <input id="address_line1" name="address_line1" value="{{ old('address_line1') }}" required class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                            @error('address_line1') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-[14px] font-medium" for="address_line2">Address line 2</label>
                            <input id="address_line2" name="address_line2" value="{{ old('address_line2') }}" class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-[14px] font-medium" for="city">City</label>
                                <input id="city" name="city" value="{{ old('city') }}" required class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                                @error('city') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="mb-1 block text-[14px] font-medium" for="country">Country</label>
                                <input id="country" name="country" x-model="country" value="{{ old('country', 'United Arab Emirates') }}" required autocomplete="country-name" class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                                @error('country') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="mb-1 block text-[14px] font-medium" for="emirate">
                                    Emirate
                                    <span class="font-normal text-muted" x-show="country !== 'United Arab Emirates'">(optional)</span>
                                </label>
                                <select id="emirate" name="emirate" class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none" :required="country === 'United Arab Emirates'">
                                    <option value="">Select emirate</option>
                                    @foreach (\App\Support\Emirates::OPTIONS as $value => $label)
                                        <option value="{{ $value }}" @selected(old('emirate') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('emirate') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="mb-1 block text-[14px] font-medium" for="postal_code">Postal code</label>
                                <input id="postal_code" name="postal_code" value="{{ old('postal_code') }}" class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                            </div>
                        </div>

                        <fieldset class="space-y-3">
                            <legend class="mb-1 text-[14px] font-medium">Payment method</legend>
                            @foreach ($methods as $value => $label)
                                <label class="flex cursor-pointer items-start gap-3 rounded-[10px] border border-muted px-4 py-3 hover:border-brand-600">
                                    <input type="radio" name="payment_method" value="{{ $value }}" class="mt-1" x-model="method" @checked(old('payment_method', array_key_first($methods)) === $value)>
                                    <span>
                                        <span class="block text-[15px] font-medium text-ink">{{ $label }}</span>
                                    </span>
                                </label>
                            @endforeach
                            @error('payment_method') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        </fieldset>

                        <div x-show="method === 'bank_transfer'" x-cloak class="space-y-3 rounded-[10px] border border-brand-600/30 bg-brand-50/50 p-4">
                            <p class="text-[14px] font-medium text-ink">Select bank account</p>
                            @forelse ($banks as $bank)
                                <label class="flex cursor-pointer items-start gap-3 rounded-[8px] border border-muted bg-white px-3 py-3">
                                    <input type="radio" name="payment_bank_id" value="{{ $bank->id }}" class="mt-1" @checked((string) old('payment_bank_id') === (string) $bank->id || ($loop->first && ! old('payment_bank_id')))>
                                    <span class="text-[14px] text-ink">
                                        <span class="font-medium">{{ $bank->name }}</span>
                                        <span class="mt-1 block text-muted">{{ $bank->bank_name }} · {{ $bank->account_name }} · {{ $bank->account_number }}</span>
                                        @if ($bank->iban)
                                            <span class="mt-0.5 block text-muted">IBAN {{ $bank->iban }}</span>
                                        @endif
                                    </span>
                                </label>
                            @empty
                                <p class="text-[14px] text-amber-900">No active bank accounts are configured yet.</p>
                            @endforelse
                            @error('payment_bank_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                            @if (filled($disclaimer))
                                <p class="text-[13px] leading-relaxed text-brand-900">{{ $disclaimer }}</p>
                            @endif
                        </div>

                        <div>
                            <label class="mb-1 block text-[14px] font-medium" for="notes">Order notes</label>
                            <textarea id="notes" name="notes" rows="3" class="w-full rounded-[10px] border border-muted px-4 py-3 focus:border-brand-600 focus:outline-none">{{ old('notes') }}</textarea>
                        </div>

                        <button type="submit" class="inline-flex h-12 w-full items-center justify-center rounded-[10px] bg-brand-600 px-6 text-[16px] font-medium text-white hover:bg-brand-700 sm:w-auto">Place order</button>
                    </form>
                @endif
            </div>

            <aside class="h-fit rounded-[10px] border border-muted bg-white p-6">
                <h2 class="text-[18px] font-medium text-ink">Order summary</h2>
                <ul class="mt-4 space-y-3">
                    @foreach ($lines as $line)
                        <li class="flex justify-between gap-3 text-[14px]">
                            <span class="text-ink">{{ $line['product']->display_name }} × {{ $line['qty'] }}</span>
                            <span class="shrink-0 font-medium">{{ \App\Models\Product::formatAed($line['line_total']) }}</span>
                        </li>
                    @endforeach
                </ul>
                <dl class="mt-5 space-y-2 border-t border-muted/40 pt-4 text-[14px]">
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">Subtotal</dt>
                        <dd class="font-medium text-ink">{{ \App\Models\Product::formatAed($subtotal) }}</dd>
                    </div>
                    @if (($vat ?? 0) > 0)
                        <div class="flex justify-between gap-3">
                            <dt class="text-muted">VAT ({{ rtrim(rtrim(number_format(\App\Support\SiteContent::vatPercent(), 2), '0'), '.') }}%)</dt>
                            <dd class="font-medium text-ink">{{ \App\Models\Product::formatAed($vat) }}</dd>
                        </div>
                    @else
                        <div class="flex justify-between gap-3">
                            <dt class="text-muted">VAT</dt>
                            <dd class="font-medium text-ink">Not applied online</dd>
                        </div>
                    @endif
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">Delivery</dt>
                        <dd class="font-medium text-ink">{{ ($delivery ?? 0) > 0 ? \App\Models\Product::formatAed($delivery) : 'Free / arranged with sales' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-t border-muted/40 pt-3 text-[18px]">
                        <dt class="font-medium text-ink">Total</dt>
                        <dd class="font-medium text-brand-600">{{ \App\Models\Product::formatAed($total ?? $subtotal) }}</dd>
                    </div>
                </dl>
                <a href="{{ route('cart') }}" class="mt-4 inline-block text-[14px] text-brand-600 hover:underline">Back to cart</a>
            </aside>
        </div>
    </section>
@endsection
