<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Basic info')->columns(2)->columnSpanFull()->schema([
                    TextInput::make('name')
                        ->required()
                        ->columnSpanFull(),
                    TextInput::make('sku')
                        ->label('SKU')
                        ->required(),
                    TextInput::make('slug')
                        ->required(),
                    Select::make('brand_id')
                        ->label('Brand')
                        ->relationship('brand', 'name')
                        ->searchable()
                        ->preload()
                        ->placeholder('No brand'),
                    Select::make('categories')
                        ->label('Categories')
                        ->relationship('categories', 'name')
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->placeholder('No categories'),
                    Textarea::make('short_description')
                        ->default(null)
                        ->rows(2)
                        ->columnSpanFull(),
                    Textarea::make('description')
                        ->default(null)
                        ->rows(6)
                        ->columnSpanFull(),
                ]),
                Section::make('Media')->columns(2)->columnSpanFull()->schema([
                    // Stored as a path relative to storage/app/public, e.g. "products/52005350.jpg" (same as the legacy import).
                    FileUpload::make('image')
                        ->label('Main image')
                        ->image()
                        ->disk('public')
                        ->directory('products')
                        ->visibility('public')
                        ->imageEditor()
                        ->imagePreviewHeight('200')
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                        ->maxSize(4096),
                    // Stored as a JSON array of paths, e.g. ["products/52005350_a.jpg", "products/52005350_b.jpg"].
                    FileUpload::make('gallery')
                        ->label('Gallery')
                        ->image()
                        ->multiple()
                        ->reorderable()
                        ->appendFiles()
                        ->disk('public')
                        ->directory('products')
                        ->visibility('public')
                        ->imageEditor()
                        ->imagePreviewHeight('150')
                        ->panelLayout('grid')
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                        ->maxSize(4096)
                        ->helperText('Drag to reorder.'),
                ]),
                Section::make('Pricing & stock')->columns(3)->columnSpanFull()->schema([
                    TextInput::make('price')
                        ->required()
                        ->numeric()
                        ->default(0.0)
                        ->prefix('AED'),
                    TextInput::make('sale_price')
                        ->numeric()
                        ->default(null)
                        ->prefix('AED'),
                    TextInput::make('cost_price')
                        ->numeric()
                        ->default(null)
                        ->prefix('AED'),
                    TextInput::make('stock_qty')
                        ->label('Stock quantity')
                        ->required()
                        ->numeric()
                        ->default(0),
                    Toggle::make('manage_stock')
                        ->required()
                        ->inline(false),
                    Select::make('stock_status')
                        ->options([
                            'in_stock' => 'In stock',
                            'out_of_stock' => 'Out of stock',
                            'on_backorder' => 'On backorder',
                        ])
                        ->required()
                        ->default('in_stock')
                        ->native(false),
                    TextInput::make('unit')
                        ->default(null),
                    TextInput::make('weight')
                        ->numeric()
                        ->default(null)
                        ->suffix('kg'),
                ]),
                Section::make('Visibility')->columns(2)->columnSpanFull()->schema([
                    Toggle::make('is_active')
                        ->label('Active (visible on the site)')
                        ->required(),
                    Toggle::make('is_featured')
                        ->label('Featured (shown in Featured products)')
                        ->required(),
                ]),
                Section::make('SEO')->columns(2)->columnSpanFull()->collapsed()->schema([
                    TextInput::make('seo_title')
                        ->label('SEO title')
                        ->default(null),
                    TextInput::make('seo_description')
                        ->label('SEO description')
                        ->default(null),
                    TextInput::make('legacy_id')
                        ->label('Legacy ID')
                        ->numeric()
                        ->disabled()
                        ->dehydrated(false),
                ]),
            ]);
    }
}
