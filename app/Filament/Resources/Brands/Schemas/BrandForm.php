<?php

namespace App\Filament\Resources\Brands\Schemas;

use App\Support\RegistersMediaUploads;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class BrandForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Brand')->columns(2)->columnSpanFull()->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Set $set, ?string $state, string $operation) {
                            if ($operation === 'create') {
                                $set('slug', Str::slug($state ?? ''));
                            }
                        }),
                    TextInput::make('slug')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),
                    // Stored as a path relative to storage/app/public, e.g. "brands/partner_1633414363.jpg".
                    RegistersMediaUploads::watch(
                        FileUpload::make('logo')
                            ->label('Brand image')
                            ->image()
                            ->disk('public')
                            ->directory('brands')
                            ->visibility('public')
                            ->imageEditor()
                            ->maxSize(2048)
                            ->columnSpanFull(),
                        'brands'
                    ),
                    Textarea::make('description')
                        ->rows(3)
                        ->columnSpanFull(),
                    Toggle::make('is_featured')
                        ->label('Featured (shown in the homepage brand strip)')
                        ->default(false),
                    Toggle::make('is_active')
                        ->label('Active (listed on the Brands page)')
                        ->default(true),
                    TextInput::make('sort')
                        ->label('Sort order')
                        ->required()
                        ->numeric()
                        ->default(0),
                    TextInput::make('legacy_id')
                        ->label('Old site ID')
                        ->numeric()
                        ->disabled()
                        ->dehydrated(false)
                        ->visibleOn('edit'),
                ]),
            ]);
    }
}
