<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Inquiries\InquiryResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Product;
use App\Models\Subscriber;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OrdersStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $newOrders = Order::query()->where('status', Order::STATUS_PENDING)->count();
        $newEnquiries = Inquiry::query()->where('status', 'new')->count();
        $subscribers = Subscriber::query()->count();
        $lowStock = Product::query()
            ->where('is_active', true)
            ->where('manage_stock', true)
            ->where('stock_qty', '<=', 5)
            ->count();

        return [
            Stat::make('Pending orders', (string) $newOrders)
                ->description('Awaiting confirmation')
                ->url(OrderResource::getUrl('index')),
            Stat::make('New enquiries', (string) $newEnquiries)
                ->description('Contact, quote, trade, catalogue')
                ->url(InquiryResource::getUrl('index')),
            Stat::make('Subscribers', (string) $subscribers)
                ->description('Newsletter list')
                ->url(SubscriberResource::getUrl('index')),
            Stat::make('Low stock', (string) $lowStock)
                ->description('Managed stock ≤ 5')
                ->url(ProductResource::getUrl('index')),
        ];
    }
}
