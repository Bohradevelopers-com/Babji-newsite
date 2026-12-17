<?php

namespace App\Filament\Resources\PaymentBanks\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PaymentBankForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Bank account')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')
                    ->label('Display name')
                    ->helperText('Shown at checkout, e.g. “Main AED account”.')
                    ->required()
                    ->maxLength(255),
                TextInput::make('bank_name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('account_name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('account_number')
                    ->required()
                    ->maxLength(100),
                TextInput::make('iban')
                    ->label('IBAN')
                    ->maxLength(50),
                TextInput::make('swift')
                    ->label('SWIFT / BIC')
                    ->maxLength(50),
                Textarea::make('notes')
                    ->rows(2)
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->label('Active (shown at checkout)')
                    ->default(true)
                    ->inline(false),
                TextInput::make('sort')
                    ->label('Sort order')
                    ->numeric()
                    ->default(0)
                    ->required(),
            ]),
        ]);
    }
}
