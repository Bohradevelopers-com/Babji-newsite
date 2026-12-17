<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Status')->columns(2)->columnSpanFull()->schema([
                TextInput::make('number')->disabled()->dehydrated(false),
                Select::make('status')
                    ->options(Order::STATUSES)
                    ->required()
                    ->native(false),
                Select::make('payment_method')
                    ->options(Order::PAYMENT_METHODS)
                    ->disabled()
                    ->dehydrated(false),
                Select::make('payment_status')
                    ->options(Order::PAYMENT_STATUSES)
                    ->required()
                    ->native(false),
                Textarea::make('notes')
                    ->rows(3)
                    ->columnSpanFull(),
            ]),
            Section::make('Customer')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->disabled()->dehydrated(false),
                TextInput::make('email')->disabled()->dehydrated(false),
                TextInput::make('phone')->disabled()->dehydrated(false),
                TextInput::make('company')->disabled()->dehydrated(false),
                TextInput::make('address_line1')->disabled()->dehydrated(false)->columnSpanFull(),
                TextInput::make('address_line2')->disabled()->dehydrated(false)->columnSpanFull(),
                TextInput::make('city')->disabled()->dehydrated(false),
                TextInput::make('emirate')->disabled()->dehydrated(false),
                TextInput::make('country')->disabled()->dehydrated(false),
                TextInput::make('postal_code')->disabled()->dehydrated(false),
            ]),
        ]);
    }
}
