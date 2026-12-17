<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use App\Models\Product;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Order')->columns(3)->schema([
                TextEntry::make('number'),
                TextEntry::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Order::STATUSES[$state] ?? (string) $state),
                TextEntry::make('created_at')->dateTime(),
                TextEntry::make('payment_method')
                    ->formatStateUsing(fn (?string $state): string => Order::PAYMENT_METHODS[$state] ?? (string) $state),
                TextEntry::make('payment_status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Order::PAYMENT_STATUSES[$state] ?? (string) $state),
                TextEntry::make('total')
                    ->formatStateUsing(fn ($state): string => Product::formatAed((float) $state)),
            ]),
            Section::make('Customer')->columns(2)->schema([
                TextEntry::make('name'),
                TextEntry::make('email'),
                TextEntry::make('phone')->placeholder('—'),
                TextEntry::make('company')->placeholder('—'),
                TextEntry::make('address_line1')->label('Address')->columnSpanFull(),
                TextEntry::make('address_line2')->hidden(fn ($state): bool => blank($state))->columnSpanFull(),
                TextEntry::make('city'),
                TextEntry::make('emirate')->placeholder('—'),
                TextEntry::make('country'),
                TextEntry::make('postal_code')->placeholder('—'),
            ]),
            Section::make('Bank transfer details')
                ->visible(fn (Order $record): bool => $record->payment_method === Order::PAYMENT_BANK_TRANSFER)
                ->schema([
                    TextEntry::make('payment_bank.name')->label('Account label')->placeholder('—'),
                    TextEntry::make('payment_bank.bank_name')->label('Bank')->placeholder('—'),
                    TextEntry::make('payment_bank.account_name')->label('Account name')->placeholder('—'),
                    TextEntry::make('payment_bank.account_number')->label('Account number')->placeholder('—'),
                    TextEntry::make('payment_bank.iban')->label('IBAN')->placeholder('—'),
                    TextEntry::make('payment_bank.swift')->label('SWIFT')->placeholder('—'),
                ]),
            Section::make('Items')->schema([
                RepeatableEntry::make('items')->schema([
                    TextEntry::make('sku')->label('SKU'),
                    TextEntry::make('name'),
                    TextEntry::make('qty'),
                    TextEntry::make('unit_price')
                        ->formatStateUsing(fn ($state): string => Product::formatAed((float) $state)),
                    TextEntry::make('line_total')
                        ->formatStateUsing(fn ($state): string => Product::formatAed((float) $state)),
                ])->columns(5),
            ]),
            Section::make('Notes')->schema([
                TextEntry::make('notes')->placeholder('—')->columnSpanFull(),
            ]),
        ]);
    }
}
