<?php

namespace App\Filament\Resources\PaymentBanks;

use App\Filament\Resources\PaymentBanks\Pages\CreatePaymentBank;
use App\Filament\Resources\PaymentBanks\Pages\EditPaymentBank;
use App\Filament\Resources\PaymentBanks\Pages\ListPaymentBanks;
use App\Filament\Resources\PaymentBanks\Schemas\PaymentBankForm;
use App\Filament\Resources\PaymentBanks\Tables\PaymentBanksTable;
use App\Models\PaymentBank;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PaymentBankResource extends Resource
{
    protected static ?string $model = PaymentBank::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?string $navigationLabel = 'Payment banks';

    protected static ?string $modelLabel = 'payment bank';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canAccess(): bool
    {
        return auth()->user()?->canManagePaymentBanks() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return PaymentBankForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PaymentBanksTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentBanks::route('/'),
            'create' => CreatePaymentBank::route('/create'),
            'edit' => EditPaymentBank::route('/{record}/edit'),
        ];
    }
}
