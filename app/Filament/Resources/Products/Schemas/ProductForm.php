<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Support\RegistersMediaUploads;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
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
                        ->placeholder('Optional — select a brand or None')
                        ->formatStateUsing(fn ($state, string $operation) => $operation === 'edit' && blank($state) ? self::NO_BRAND : $state)
                        ->dehydrateStateUsing(fn ($state) => ($state === self::NO_BRAND || blank($state)) ? null : (int) $state)
                        ->columnSpanFull(),

                    // Category → Subcategory → Child category. These three are not product columns:
                    // the chain is saved to the category_product pivot (see SyncsProductCategories).
                    Select::make('category_id')
                        ->label('Category')
                        ->options(fn () => Category::topLevel()->orderBy('sort')->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->placeholder('No category')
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
                        ->placeholder(fn (Get $get) => self::childrenOf($get('category_id')) ? 'No subcategory' : 'None available')
                        ->disabled(fn (Get $get) => blank($get('category_id')) || self::childrenOf($get('category_id')) === [])
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('child_category_id', null))
                        ->dehydrated(false),
                    Select::make('child_category_id')
                        ->label('Child category')
                        ->options(fn (Get $get) => self::childrenOf($get('subcategory_id')))
                        ->searchable()
                        ->placeholder(fn (Get $get) => self::childrenOf($get('subcategory_id')) ? 'No child category' : 'None available')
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
                        ->label('Slug')
                        ->validationAttribute('slug')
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
                    RegistersMediaUploads::watch(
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
                            ->helperText('PNG/JPG, 780 × 1000 px recommended. Uploading a new image replaces and deletes the previous one.'),
                        'products'
                    ),
                    // Stored as a JSON array of paths, e.g. ["products/52005350_a.jpg", "products/52005350_b.jpg"].
                    RegistersMediaUploads::watch(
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
                        'products'
                    ),
                ]),

                Section::make('Pricing & stock')->columnSpanFull()->schema([
                    // Each price has its own "show" toggle. The input only appears (and is only
                    // required) while its toggle is on. Hidden prices keep their stored value.
                    Grid::make(['default' => 1, 'md' => 2])->schema([
                        self::priceRow('show_price', 'price', 'Guest price', true, 'Public / guest price. Switch off to show "Price on request".'),
                        self::priceRow('show_old_price', 'old_price', 'Previous price', false, 'Shown struck through for guests when higher than the guest price.'),
                        self::priceRow('show_price_segment_1', 'price_segment_1', 'B2C price', true, 'Shown to B2C customers (self-registered accounts).'),
                        self::priceRow('show_price_segment_2', 'price_segment_2', 'B2B price', true, 'Shown to B2B customers only.'),
                        self::priceRow('show_price_segment_3', 'price_segment_3', 'Wholesale price', true, 'Best trade price — shown to Wholesale customers only.'),
                    ]),
                    Grid::make(['default' => 1, 'md' => 2])->schema([
                        TextInput::make('stock_qty')
                            ->label('Stock')
                            ->required()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->suffix('items'),
                        TextInput::make('unit')
                            ->default(null)
                            ->maxLength(50)
                            ->helperText('For example NOS, PCS, SET.'),
                    ]),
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
                        ->required(fn (string $operation) => $operation === 'create'),
                    RichEditor::make('policy')
                        ->label('Buy / return policy')
                        ->required(fn (string $operation) => $operation === 'create'),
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
                        ->placeholder('No mood')
                        ->required(fn (string $operation) => $operation === 'create')
                        ->native(false),
                ]),

                Section::make('Visibility')->columns(3)->columnSpanFull()->schema([
                    Toggle::make('is_active')
                        ->label('Active (visible on the site)')
                        ->default(true),
                    Toggle::make('cart_enabled')
                        ->label('Allow Add to Cart')
                        ->helperText('Only when site cart is enabled in Site settings, and a storefront price is shown.')
                        ->default(false),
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

    /**
     * One price: a "show" toggle and, while it is on, the price input (required only then).
     */
    private static function priceRow(string $toggle, string $input, string $label, bool $defaultOn, string $hint): Grid
    {
        return Grid::make(['default' => 1, 'sm' => 12])
            ->extraAttributes(['class' => 'items-start'])
            ->schema([
                Toggle::make($toggle)
                    ->label('Show '.$label)
                    ->inline(false)
                    ->default($defaultOn)
                    ->live()
                    ->columnSpan(['default' => 1, 'sm' => 4]),
                TextInput::make($input)
                    ->label($label)
                    ->validationAttribute($label)
                    ->prefix('AED')
                    ->numeric()
                    ->minValue(0)
                    ->default(null)
                    ->visible(fn (Get $get) => (bool) $get($toggle))
                    ->required(fn (Get $get) => (bool) $get($toggle))
                    ->helperText($hint)
                    ->columnSpan(['default' => 1, 'sm' => 8]),
            ]);
    }
}
