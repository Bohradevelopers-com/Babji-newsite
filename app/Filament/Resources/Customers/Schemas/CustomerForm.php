<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Models\Customer;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->required()->maxLength(120),
            TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
            TextInput::make('phone')->tel()->maxLength(40),
            TextInput::make('company')->maxLength(120),
            Select::make('segment')
                ->label('Price segment')
                ->options(Customer::SEGMENTS)
                ->placeholder('Guest / public price')
                ->native(false)
                ->helperText('Wholesale → wholesale price column, B2B → B2B, B2C → B2C. Empty = guest price.'),
            Toggle::make('is_active')->label('Active')->default(true)->inline(false),
            Placeholder::make('email_verified_status')
                ->label('Email verified')
                ->content(fn (?Customer $record): string => $record?->hasVerifiedEmail()
                    ? 'Yes — '.$record->email_verified_at?->toDayDateTimeString()
                    : 'No'),
            Placeholder::make('orders_enquiries')
                ->label('Orders & enquiries')
                ->content(function (?Customer $record): HtmlString {
                    if (! $record) {
                        return new HtmlString('—');
                    }

                    $orders = $record->orders()->count();
                    $enquiries = $record->inquiries()->count();

                    return new HtmlString(
                        e($orders).' order(s), '.e($enquiries).' enquir'.($enquiries === 1 ? 'y' : 'ies')
                    );
                })
                ->columnSpanFull(),
            TextInput::make('password')
                ->password()
                ->revealable()
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->required(fn (string $operation): bool => $operation === 'create')
                ->helperText('Leave blank when editing to keep the current password.')
                ->columnSpanFull(),
        ]);
    }
}
