<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Support\ProductBulkEditor;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['brand', 'categories.parent.parent']))
            ->defaultSort('name')
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->columns([
                ImageColumn::make('image')
                    ->label('Image')
                    ->disk('public')
                    ->square()
                    ->imageSize(48)
                    ->checkFileExistence(false),
                TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->limit(50)
                    ->tooltip(fn (Product $record) => $record->name),
                TextColumn::make('brand.name')
                    ->label('Brand')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('category_path')
                    ->label('Category')
                    ->placeholder('—')
                    ->wrap()
                    ->toggleable(),
                TextColumn::make('price')
                    ->label('Price')
                    ->formatStateUsing(fn ($state, Product $record) => $record->shows_price ? Product::formatAed((float) $state) : 'On request')
                    ->sortable(),
                IconColumn::make('show_price')
                    ->label('Price shown')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('stock_qty')
                    ->label('Stock')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('views')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                ToggleColumn::make('cart_enabled')
                    ->label('Add to Cart')
                    ->toggleable(),
                ToggleColumn::make('is_featured')->label('Featured'),
                ToggleColumn::make('is_active')->label('Active'),
                TextColumn::make('mood')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => Product::MOODS[$state] ?? $state)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('legacy_id')
                    ->label('Old ID')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('brand_id')
                    ->label('Brand')
                    ->options(fn () => Brand::orderBy('name')->pluck('name', 'id')->all())
                    ->searchable(),
                SelectFilter::make('category')
                    ->label('Category')
                    ->options(fn () => Category::topLevel()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('categories', fn (Builder $q) => $q->where('categories.id', $data['value']))
                        : $query),
                SelectFilter::make('mood')->options(Product::MOODS),
                TernaryFilter::make('cart_enabled')->label('Allow cart'),
                TernaryFilter::make('is_new_arrival')->label('New stock arrival'),
                TernaryFilter::make('is_special_offer')->label('Special offer'),
                TernaryFilter::make('is_stock_clearance')->label('Stock clearance'),
                TernaryFilter::make('show_price')
                    ->label('Price hidden')
                    ->placeholder('All')
                    ->trueLabel('Price shown')
                    ->falseLabel('Price hidden')
                    ->queries(
                        true: fn (Builder $query) => $query->where('show_price', true)->where('price', '>', 0),
                        false: fn (Builder $query) => $query->where(fn (Builder $q) => $q->where('show_price', false)->orWhere('price', '<=', 0)->orWhereNull('price')),
                        blank: fn (Builder $query) => $query,
                    ),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    self::bulkEdit(),
                    self::bulkSet('activate', 'Activate', 'is_active', true, Heroicon::OutlinedCheckCircle),
                    self::bulkSet('deactivate', 'Deactivate', 'is_active', false, Heroicon::OutlinedXCircle),
                    self::bulkSet('enableCart', 'Enable cart', 'cart_enabled', true, Heroicon::OutlinedShoppingCart),
                    self::bulkSet('disableCart', 'Disable cart', 'cart_enabled', false, Heroicon::OutlinedShoppingCart),
                    self::bulkSet('feature', 'Mark as featured', 'is_featured', true, Heroicon::OutlinedStar),
                    self::bulkSet('unfeature', 'Remove from featured', 'is_featured', false, Heroicon::OutlinedStar),
                    self::bulkSetCategory(),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Modal bulk edit: only fields the admin fills are applied to the selection.
     * Uses yes/no string keys — Filament Select can drop a literal "0" option value.
     */
    private static function bulkEdit(): BulkAction
    {
        $yesNo = ['yes' => 'Yes', 'no' => 'No'];

        return BulkAction::make('bulkEdit')
            ->label('Bulk edit')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->modalHeading('Bulk edit selected products')
            ->modalDescription('Only fields you change are updated. Leave a field empty to skip it.')
            ->schema([
                Select::make('is_active')->label('Active')->options($yesNo)->placeholder('Leave unchanged')->native(false),
                Select::make('cart_enabled')->label('Allow Add to Cart')->options($yesNo)->placeholder('Leave unchanged')->native(false),
                Select::make('is_featured')->label('Featured')->options($yesNo)->placeholder('Leave unchanged')->native(false),
                Select::make('is_new_arrival')->label('New stock arrival')->options($yesNo)->placeholder('Leave unchanged')->native(false),
                Select::make('is_special_offer')->label('Special offer')->options($yesNo)->placeholder('Leave unchanged')->native(false),
                Select::make('is_stock_clearance')->label('Stock clearance')->options($yesNo)->placeholder('Leave unchanged')->native(false),
                Select::make('show_price')->label('Show guest price')->options($yesNo)->placeholder('Leave unchanged')->native(false),
                Select::make('mood')
                    ->label('Mood')
                    ->options(Product::MOODS)
                    ->placeholder('Leave unchanged')
                    ->native(false),
            ])
            ->action(function (Collection $records, array $data): void {
                ProductBulkEditor::apply($records, $data);
            })
            ->deselectRecordsAfterCompletion()
            ->successNotificationTitle('Products updated');
    }

    /** Put the selected products in one category chain (or clear their category). */
    private static function bulkSetCategory(): BulkAction
    {
        return BulkAction::make('setCategory')
            ->label('Set category')
            ->icon(Heroicon::OutlinedFolder)
            ->modalHeading('Set category for the selected products')
            ->modalDescription('Replaces the current categories of the selected products. To remove categories, tick “Clear all categories” — leaving the selects empty without that tick does nothing.')
            ->schema([
                Select::make('category_id')->label('Category')
                    ->options(fn () => Category::topLevel()->orderBy('sort')->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()->live()
                    ->afterStateUpdated(function (Set $set) {
                        $set('subcategory_id', null);
                        $set('child_category_id', null);
                    }),
                Select::make('subcategory_id')->label('Subcategory')
                    ->options(fn (Get $get) => blank($get('category_id')) ? [] : Category::where('parent_id', $get('category_id'))->orderBy('sort')->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()->live()
                    ->afterStateUpdated(fn (Set $set) => $set('child_category_id', null)),
                Select::make('child_category_id')->label('Child category')
                    ->options(fn (Get $get) => blank($get('subcategory_id')) ? [] : Category::where('parent_id', $get('subcategory_id'))->orderBy('sort')->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable(),
                Toggle::make('clear_categories')
                    ->label('Clear all categories from the selected products')
                    ->helperText('Required if every category field above is left empty.')
                    ->inline(false),
            ])
            ->action(function (Collection $records, array $data) {
                $ids = collect([$data['category_id'] ?? null, $data['subcategory_id'] ?? null, $data['child_category_id'] ?? null])
                    ->filter()->map(fn ($id) => (int) $id)->values()->all();

                if ($ids === [] && ! ($data['clear_categories'] ?? false)) {
                    return;
                }

                $records->each(fn (Product $product) => $product->categories()->sync($ids));
                Category::flushMenuCache();
            })
            ->deselectRecordsAfterCompletion()
            ->successNotificationTitle('Categories updated');
    }

    private static function bulkSet(string $name, string $label, string $column, bool $value, Heroicon $icon): BulkAction
    {
        return BulkAction::make($name)
            ->label($label)
            ->icon($icon)
            ->requiresConfirmation()
            ->action(function (Collection $records) use ($column, $value): void {
                $ids = $records->modelKeys();
                if ($ids === []) {
                    return;
                }
                Product::query()->whereIn('id', $ids)->update([$column => $value]);
            })
            ->deselectRecordsAfterCompletion()
            ->successNotificationTitle('Products updated');
    }
}
