@extends('layouts.app')

@section('title', 'Order '.$order->number)

@section('content')
    <section class="container-site pb-[56px] pt-[40px] lg:pb-[100px] lg:pt-[64px]">
        <div class="mx-auto max-w-2xl">
            <p class="text-[14px] font-medium uppercase tracking-wide text-brand-600">Order placed</p>
            <h1 class="mt-2 text-[32px] font-medium text-ink lg:text-[40px]">Thank you</h1>
            <p class="mt-4 text-[17px] font-light text-muted">{{ $message }}</p>
            <p class="mt-4 text-[16px] text-ink">Order number: <span class="font-medium">{{ $order->number }}</span></p>
            <p class="mt-2 text-[15px] text-muted">Payment: {{ $order->paymentMethodLabel() }} · {{ $order->paymentStatusLabel() }}</p>
            <p class="mt-2 text-[18px] font-medium text-brand-600">Total {{ \App\Models\Product::formatAed((float) $order->total) }}</p>

            @if ($order->payment_method === \App\Models\Order::PAYMENT_BANK_TRANSFER && is_array($order->payment_bank))
                <div class="mt-8 rounded-[10px] border border-brand-600/30 bg-brand-50/60 p-5">
                    <h2 class="text-[18px] font-medium text-ink">Transfer to</h2>
                    <dl class="mt-3 space-y-1 text-[15px] text-ink">
                        <div><dt class="inline font-medium">Bank:</dt> <dd class="inline">{{ $order->payment_bank['bank_name'] ?? '—' }}</dd></div>
                        <div><dt class="inline font-medium">Account name:</dt> <dd class="inline">{{ $order->payment_bank['account_name'] ?? '—' }}</dd></div>
                        <div><dt class="inline font-medium">Account number:</dt> <dd class="inline">{{ $order->payment_bank['account_number'] ?? '—' }}</dd></div>
                        @if (! empty($order->payment_bank['iban']))
                            <div><dt class="inline font-medium">IBAN:</dt> <dd class="inline">{{ $order->payment_bank['iban'] }}</dd></div>
                        @endif
                        @if (! empty($order->payment_bank['swift']))
                            <div><dt class="inline font-medium">SWIFT:</dt> <dd class="inline">{{ $order->payment_bank['swift'] }}</dd></div>
                        @endif
                    </dl>
                    @if (filled($disclaimer))
                        <p class="mt-4 text-[14px] leading-relaxed text-brand-900">{{ $disclaimer }}</p>
                    @endif
                </div>
            @endif

            <ul class="mt-8 divide-y divide-muted/40 rounded-[10px] border border-muted bg-white">
                @foreach ($order->items as $item)
                    <li class="flex justify-between gap-3 px-4 py-3 text-[15px]">
                        <span>{{ $item->name }} × {{ $item->qty }}</span>
                        <span class="font-medium">{{ \App\Models\Product::formatAed((float) $item->line_total) }}</span>
                    </li>
                @endforeach
            </ul>

            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('products.index') }}" class="inline-flex h-12 items-center rounded-[10px] bg-brand-600 px-6 text-[16px] font-medium text-white hover:bg-brand-700">Continue shopping</a>
                @auth('customer')
                    <a href="{{ route('account.purchases') }}" class="inline-flex h-12 items-center rounded-[10px] border border-muted px-6 text-[16px] font-medium text-ink hover:border-brand-600 hover:text-brand-600">View my orders</a>
                @endauth
            </div>
        </div>
    </section>
@endsection
