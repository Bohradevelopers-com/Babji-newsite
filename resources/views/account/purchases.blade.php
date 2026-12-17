@extends('layouts.app')

@section('title', 'Orders & enquiries')

@section('content')
    <section class="container-site pb-[56px] pt-[40px] lg:pb-[100px] lg:pt-[64px]">
        <p class="text-[14px] font-medium uppercase tracking-wide text-brand-600">Account</p>
        <h1 class="mt-2 text-[32px] font-medium text-ink lg:text-[40px]">Orders &amp; enquiries</h1>
        <p class="mt-3 max-w-2xl text-[16px] font-light text-muted lg:text-[18px]">Orders and enquiries linked to your customer account appear here.</p>

        <div class="mt-10 flex flex-col gap-8 lg:flex-row lg:gap-12">
            @include('account._nav')

            <div class="min-w-0 flex-1 space-y-10">
                <div>
                    <h2 class="text-[20px] font-medium text-ink">Orders</h2>
                    @if ($orders->isEmpty())
                        <div class="mt-4 rounded-[10px] border border-dashed border-muted px-6 py-12 text-center">
                            <p class="text-[16px] text-muted">No orders yet.</p>
                            <a href="{{ route('products.index') }}" class="mt-5 inline-flex h-11 items-center rounded-[10px] bg-brand-600 px-5 text-[15px] font-medium text-white hover:bg-brand-700">Browse products</a>
                        </div>
                    @else
                        <ul class="mt-4 divide-y divide-muted/40 rounded-[10px] border border-muted bg-white">
                            @foreach ($orders as $order)
                                <li class="p-4 sm:p-5">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <p class="text-[16px] font-medium text-ink">{{ $order->number }}</p>
                                            <p class="mt-1 text-[14px] text-muted">{{ $order->paymentMethodLabel() }} · {{ $order->items->sum('qty') }} item(s)</p>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-[16px] font-medium text-brand-600">{{ \App\Models\Product::formatAed((float) $order->total) }}</p>
                                            <p class="mt-1 text-[13px] text-muted">{{ $order->statusLabel() }} · {{ $order->created_at?->format('d M Y') }}</p>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        <div class="mt-4">{{ $orders->links() }}</div>
                    @endif
                </div>

                <div>
                    <h2 class="text-[20px] font-medium text-ink">Quotes &amp; enquiries</h2>
                    @if ($enquiries->isEmpty())
                        <div class="mt-4 rounded-[10px] border border-dashed border-muted px-6 py-12 text-center">
                            <p class="text-[16px] text-muted">No quotes or enquiries yet.</p>
                            <a href="{{ route('quote') }}" class="mt-5 inline-flex h-11 items-center rounded-[10px] border border-muted px-5 text-[15px] font-medium text-ink hover:border-brand-600 hover:text-brand-600">Request a quote</a>
                        </div>
                    @else
                        <ul class="mt-4 divide-y divide-muted/40 rounded-[10px] border border-muted bg-white">
                            @foreach ($enquiries as $enquiry)
                                <li class="p-4 sm:p-5">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <p class="text-[16px] font-medium text-ink">
                                                {{ \App\Models\Inquiry::TYPES[$enquiry->type] ?? ucfirst($enquiry->type) }}
                                                @if ($enquiry->sku)
                                                    <span class="font-normal text-muted">· SKU {{ $enquiry->sku }}</span>
                                                @endif
                                            </p>
                                            @if ($enquiry->product)
                                                <a href="{{ route('products.show', $enquiry->product->slug) }}" class="mt-1 block text-[14px] text-brand-600 hover:underline">{{ $enquiry->product->name }}</a>
                                            @endif
                                            @if (filled($enquiry->message))
                                                <p class="mt-2 line-clamp-2 text-[14px] text-muted">{{ $enquiry->message }}</p>
                                            @endif
                                        </div>
                                        <div class="text-right">
                                            <span class="inline-block rounded-full bg-gray-100 px-2.5 py-0.5 text-[12px] font-medium text-ink">
                                                {{ \App\Models\Inquiry::STATUSES[$enquiry->status] ?? $enquiry->status }}
                                            </span>
                                            <p class="mt-2 text-[13px] text-muted">{{ $enquiry->created_at?->format('d M Y') }}</p>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        <div class="mt-4">{{ $enquiries->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
