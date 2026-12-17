@extends('layouts.app')

@section('title', 'My account')

@section('content')
    <section class="container-site pb-[56px] pt-[40px] lg:pb-[100px] lg:pt-[64px]">
        <p class="text-[14px] font-medium uppercase tracking-wide text-brand-600">Account</p>
        <h1 class="mt-2 text-[32px] font-medium text-ink lg:text-[40px]">My profile</h1>
        <p class="mt-3 max-w-2xl text-[16px] font-light text-muted lg:text-[18px]">Manage your details, wishlist and quote history.</p>

        @if (session('form_status'))
            <p class="mt-6 max-w-2xl rounded-[8px] bg-brand-50 px-4 py-3 text-[15px] text-brand-800">{{ session('form_status') }}</p>
        @endif

        <div class="mt-10 flex flex-col gap-8 lg:flex-row lg:gap-12">
            @include('account._nav')

            <div class="min-w-0 flex-1 space-y-6">
                <div class="rounded-[10px] border border-muted bg-white p-6 lg:p-8">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 class="text-[22px] font-medium text-ink">{{ $customer->name }}</h2>
                            <p class="mt-1 text-[15px] text-muted">{{ $customer->email }}</p>
                        </div>
                        <span class="rounded-full bg-brand-50 px-3 py-1 text-[13px] font-medium text-brand-700">{{ $customer->segmentLabel() }}</span>
                    </div>
                    <dl class="mt-6 grid gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-[13px] font-medium uppercase tracking-wide text-muted">Phone</dt>
                            <dd class="mt-1 text-[16px] text-ink">{{ $customer->phone ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[13px] font-medium uppercase tracking-wide text-muted">Company</dt>
                            <dd class="mt-1 text-[16px] text-ink">{{ $customer->company ?: '—' }}</dd>
                        </div>
                    </dl>
                    <a href="{{ route('account.edit') }}" class="mt-6 inline-flex h-11 items-center rounded-[10px] bg-brand-600 px-5 text-[15px] font-medium text-white transition hover:bg-brand-700">Edit profile</a>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <a href="{{ route('account.wishlist') }}" class="rounded-[10px] border border-muted bg-white p-5 transition hover:border-brand-600">
                        <p class="text-[18px] font-medium text-ink">Wishlist</p>
                        <p class="mt-1 text-[14px] text-muted">Saved products on this device</p>
                    </a>
                    <a href="{{ route('account.purchases') }}" class="rounded-[10px] border border-muted bg-white p-5 transition hover:border-brand-600">
                        <p class="text-[18px] font-medium text-ink">Orders &amp; enquiries</p>
                        <p class="mt-1 text-[14px] text-muted">Requests linked to your email</p>
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
