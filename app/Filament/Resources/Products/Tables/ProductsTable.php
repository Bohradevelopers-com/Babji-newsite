<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Support\Icons\Heroicon;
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
                \Filament\Tables\Columns\IconColumn::make('show_price')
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
                    self::bulkSet('activate', 'Activate', 'is_active', true, Heroicon::OutlinedCheckCircle),
                    self::bulkSet('deactivate', 'Deactivate', 'is_active', false, Heroicon::OutlinedXCircle),
                    self::bulkSet('feature', 'Mark as featured', 'is_featured', true, Heroicon::OutlinedStar),
                    self::bulkSet('unfeature', 'Remove from featured', 'is_featured', false, Heroicon::OutlinedStar),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    private static function bulkSet(string $name, string $label, string $column, bool $value, Heroicon $icon): BulkAction
    {
        return BulkAction::make($name)
            ->label($label)
            ->icon($icon)
            ->requiresConfirmation()
            ->action(fn (Collection $records) => $records->each->update([$column => $value]))
            ->deselectRecordsAfterCompletion()
            ->successNotificationTitle('Products updated');
    }
}


