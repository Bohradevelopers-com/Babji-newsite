<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Models\Category;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Shared by the three category resources. $level: 1 = category, 2 = subcategory, 3 = child category. */
class CategoriesTable
{
    public static function configure(Table $table, int $level = 1): Table
    {
        $columns = [
            ImageColumn::make('image')->disk('public')->square()->imageSize(40)->checkFileExistence(false),
            TextColumn::make('name')->searchable()->sortable(),
        ];

        if ($level === 3) {
            $columns[] = TextColumn::make('parent.name')->label('Subcategory')->sortable();
            $columns[] = TextColumn::make('parent.parent.name')->label('Category');
        } elseif ($level === 2) {
            $columns[] = TextColumn::make('parent.name')->label('Category')->sortable();
        }
        if ($level < 3) {
            $columns[] = TextColumn::make('children_count')->label($level === 1 ? 'Subcategories' : 'Child categories')->counts('children')->sortable();
        }

        $columns = array_merge($columns, [
            TextColumn::make('products_count')->label('Products')->counts('products')->sortable(),
            ToggleColumn::make('show_in_menu')->label('Show in menu'),
            ToggleColumn::make('is_active')->label('Active'),
            TextColumn::make('sort')->label('Sort')->numeric()->sortable(),
            TextColumn::make('slug')->searchable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('legacy_id')->label('Old ID')->toggleable(isToggledHiddenByDefault: true),
        ]);

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $level === 3 ? $query->with('parent.parent') : $query->with('parent'))
            ->defaultSort('sort')
            ->columns($columns)
            ->filters([
                TernaryFilter::make('show_in_menu')->label('Show in menu'),
                TernaryFilter::make('is_active')->label('Active'),
            ])
            ->recordActions([
                EditAction::make(),
                self::guardedDelete(DeleteAction::make()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->before(function (DeleteBulkAction $action, Collection $records) {
                        if (Category::whereIn('parent_id', $records->pluck('id'))->exists()) {
                            Notification::make()->danger()->title('Some of these have subcategories')
                                ->body('Move or delete the ones underneath first.')->send();
                            $action->cancel();
                        }
                    }),
                ]),
            ]);
    }

    /** Stops a delete that would orphan the categories underneath. */
    public static function guardedDelete(DeleteAction $action): DeleteAction
    {
        return $action->before(function (DeleteAction $action, Category $record) {
            if ($record->children()->exists()) {
                Notification::make()->danger()->title('This has subcategories')
                    ->body('Move or delete the ones underneath first.')->send();
                $action->cancel();
            }
        });
    }
}
