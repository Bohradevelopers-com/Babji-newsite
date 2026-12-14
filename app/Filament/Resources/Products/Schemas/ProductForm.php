<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    /** Value used by the Brand select for "this product has no brand". */
    public const NO_BRAND = 'none';

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Basic info')->columns(2)->columnSpanFull()->schema([
                    Select::make('brand_id')
                        ->label('Brand')
                        ->options(fn () => [self::NO_BRAND => 'None'] + Brand::orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->required()
                        ->placeholder('Select a brand (or None)')
                        ->formatStateUsing(fn ($state, string $operation) => $operation === 'edit' && blank($state) ? self::NO_BRAND : $state)
                        ->dehydrateStateUsing(fn ($state) => ($state === self::NO_BRAND || blank($state)) ? null : (int) $state)
                        ->columnSpanFull(),

                    // Category → Subcategory → Child category. These three are not product columns:
                    // the chain is saved to the category_product pivot (see SyncsProductCategories).
                    Select::make('category_id')
                        ->label('Category')
                        ->options(fn () => Category::topLevel()->orderBy('sort')->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Set $set) {
                            $set('subcategory_id', null);
                            $set('child_category_id', null);
                        })
                        ->dehydrated(false),
                    Select::make('subcategory_id')
                        ->label('Subcategory')
                        ->options(fn (Get $get) => self::childrenOf($get('category_id')))
                        ->searchable()
                        ->placeholder(fn (Get $get) => self::childrenOf($get('category_id')) ? 'Select a subcategory' : 'None available')
                        ->required(fn (Get $get) => self::childrenOf($get('category_id')) !== [])
                        ->disabled(fn (Get $get) => blank($get('category_id')) || self::childrenOf($get('category_id')) === [])
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('child_category_id', null))
                        ->dehydrated(false),
                    Select::make('child_category_id')
                        ->label('Child category')
                        ->options(fn (Get $get) => self::childrenOf($get('subcategory_id')))
                        ->searchable()
                        ->placeholder(fn (Get $get) => self::childrenOf($get('subcategory_id')) ? 'Select a child category' : 'None available')
                        ->required(fn (Get $get) => self::childrenOf($get('subcategory_id')) !== [])
                        ->disabled(fn (Get $get) => blank($get('subcategory_id')) || self::childrenOf($get('subcategory_id')) === [])
                        ->dehydrated(false),

                    TextInput::make('name')
                        ->label('Product name')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Set $set, ?string $state, string $operation) {
                            if ($operation === 'create') {
                                $set('slug', Str::slug($state ?? ''));
                            }
                        })
                        ->columnSpanFull(),
                    TextInput::make('slug')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),
                    TextInput::make('sku')
                        ->label('SKU')
                        ->required()
                        ->maxLength(255)
                        ->default(fn () => Str::upper(Str::random(11)))
                        ->unique(ignoreRecord: true),
                    TextInput::make('legacy_id')
                        ->label('Old site ID')
                        ->numeric()
                        ->disabled()
                        ->dehydrated(false)
                        ->visibleOn('edit'),
                ]),

                Section::make('Media')->columns(2)->columnSpanFull()->schema([
                    // Stored as a path relative to storage/app/public, e.g. "products/52005350.jpg" (same as the legacy import).
                    FileUpload::make('image')
                        ->label('Featured image')
                        ->image()
                        ->disk('public')
                        ->directory('products')
                        ->visibility('public')
                        ->imageEditor()
                        ->imagePreviewHeight('200')
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                        ->maxSize(4096)
                        ->required(fn (string $operation) => $operation === 'create')
                        ->helperText('PNG/JPG, 780 × 1000 px recommended.'),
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
                        ->helperText('Several images allowed. Drag to reorder.'),
                ]),

                Section::make('Pricing & stock')->columns(3)->columnSpanFull()->schema([
                    TextInput::make('price')
                        ->label('Current price')
                        ->required()
                        ->numeric()
                        ->minValue(0)
                        ->default(null)
                        ->prefix('AED'),
                    TextInput::make('old_price')
                        ->label('Previous price')
                        ->numeric()
                        ->minValue(0)
                        ->default(null)
                        ->prefix('AED')
                        ->helperText('Optional. Shown struck through when higher than the current price.'),
                    TextInput::make('unit')
                        ->default(null)
                        ->maxLength(50)
                        ->helperText('For example NOS, PCS, SET.'),
                    TextInput::make('price_segment_1')
                        ->label('Segment 1 price')
                        ->required()
                        ->numeric()
                        ->minValue(0)
                        ->default(null)
                        ->prefix('AED'),
                    TextInput::make('price_segment_2')
                        ->label('Segment 2 price')
                        ->required()
                        ->numeric()
                        ->minValue(0)
                        ->default(null)
                        ->prefix('AED'),
                    TextInput::make('price_segment_3')
                        ->label('Segment 3 price')
                        ->required()
                        ->numeric()
                        ->minValue(0)
                        ->default(null)
                        ->prefix('AED'),
                    TextInput::make('stock_qty')
                        ->label('Stock')
                        ->required()
                        ->integer()
                        ->minValue(0)
                        ->default(0)
                        ->suffix('items'),
                ]),

                Section::make('Details')->columnSpanFull()->schema([
                    Repeater::make('specifications')
                        ->label('Specification')
                        ->simple(TextInput::make('spec')->label('Specification')->required()->maxLength(500))
                        ->addActionLabel('Add specification')
                        ->reorderable()
                        ->defaultItems(0)
                        ->helperText('One line per row, for example "Material: steel".'),
                    Textarea::make('short_description')
                        ->default(null)
                        ->rows(2)
                        ->maxLength(1000),
                    RichEditor::make('description')
                        ->required(),
                    RichEditor::make('policy')
                        ->label('Buy / return policy')
                        ->required(),
                ]),

                Section::make('Tags & mood')->columns(2)->columnSpanFull()->schema([
                    Select::make('tags')
                        ->relationship('tags', 'name')
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->createOptionForm([
                            TextInput::make('name')->required()->maxLength(255),
                        ]),
                    Select::make('mood')
                        ->options(Product::MOODS)
                        ->required()
                        ->native(false),
                ]),

                Section::make('Visibility')->columns(3)->columnSpanFull()->schema([
                    Toggle::make('is_active')
                        ->label('Active (visible on the site)')
                        ->default(true),
                    Toggle::make('is_featured')
                        ->label('Featured (shown in Featured products on the homepage)')
                        ->default(false),
                    Toggle::make('is_new_arrival')
                        ->label('New stock arrival')
                        ->default(false),
                    Toggle::make('is_special_offer')
                        ->label('Special offer')
                        ->default(false),
                    Toggle::make('is_stock_clearance')
                        ->label('Stock clearance')
                        ->default(false),
                ]),

                Section::make('SEO')->columnSpanFull()->collapsed()->schema([
                    TextInput::make('seo_title')
                        ->label('Meta title')
                        ->maxLength(255)
                        ->default(null),
                    Textarea::make('meta_keywords')
                        ->label('Meta keywords')
                        ->rows(2)
                        ->default(null),
                    Textarea::make('seo_description')
                        ->label('Meta description')
                        ->rows(3)
                        ->maxLength(500)
                        ->default(null),
                ]),
            ]);
    }

    /** @return array<int,string> id => name of the direct children of a category. */
    private static function childrenOf(mixed $parentId): array
    {
        if (blank($parentId)) {
            return [];
        }

        return Category::where('parent_id', $parentId)->orderBy('sort')->orderBy('name')->pluck('name', 'id')->all();
    }
}
