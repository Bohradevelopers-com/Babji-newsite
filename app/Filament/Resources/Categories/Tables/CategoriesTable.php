<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Models\Category;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Category tables. $level: 1 = category, 2 = subcategory, 3 = child category.
 * $inline = true is the relation-manager version shown on the parent's edit page
 * (no parent column, drag-to-reorder, create button, drill-down link).
 */
class CategoriesTable
{
    public static function configure(Table $table, int $level = 1, bool $inline = false): Table
    {
        $columns = [
            ImageColumn::make('image')->disk('public')->square()->imageSize(40)->checkFileExistence(false),
            TextColumn::make('name')->searchable()->sortable(),
        ];

        if (! $inline) {
            if ($level === 3) {
                $columns[] = TextColumn::make('parent.name')->label('Subcategory')->sortable();
                $columns[] = TextColumn::make('parent.parent.name')->label('Category');
            } elseif ($level === 2) {
                $columns[] = TextColumn::make('parent.name')->label('Category')->sortable();
            }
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

        $recordActions = [EditAction::make()];
        if ($inline && $level === 2) {
            // Drill down: a subcategory's own page lists its child categories.
            $recordActions[] = Action::make('children')
                ->label('Child categories')
                ->icon(Heroicon::OutlinedFolderOpen)
                ->url(fn (Category $record) => \App\Filament\Resources\Subcategories\SubcategoryResource::getUrl('edit', ['record' => $record]));
        }
        $recordActions[] = self::guardedDelete(DeleteAction::make());

        $table = $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with($level === 3 ? 'parent.parent' : 'parent'))
            ->defaultSort('sort')
            ->columns($columns)
            ->filters([
                TernaryFilter::make('show_in_menu')->label('Show in menu'),
                TernaryFilter::make('is_active')->label('Active'),
            ])
            ->recordActions($recordActions)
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

        if ($inline) {
            $table = $table
                ->reorderable('sort')
                ->headerActions([CreateAction::make()->label($level === 2 ? 'New subcategory' : 'New child category')]);
        }

        return $table;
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
