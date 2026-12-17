<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use App\Models\Product;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')->searchable()->sortable()->copyable(),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('email')->searchable()->toggleable(),
                TextColumn::make('payment_method')
                    ->formatStateUsing(fn (?string $state): string => Order::PAYMENT_METHODS[$state] ?? (string) $state)
                    ->sortable(),
                SelectColumn::make('payment_status')
                    ->options(Order::PAYMENT_STATUSES)
                    ->sortable(),
                SelectColumn::make('status')
                    ->options(Order::STATUSES)
                    ->sortable(),
                TextColumn::make('total')
                    ->formatStateUsing(fn ($state): string => Product::formatAed((float) $state))
                    ->sortable(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(Order::STATUSES),
                SelectFilter::make('payment_method')->options(Order::PAYMENT_METHODS),
                SelectFilter::make('payment_status')->options(Order::PAYMENT_STATUSES),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
