<?php

namespace App\Filament\Resources\ChildCategories;

use App\Filament\Resources\Categories\Schemas\CategoryForm;
use App\Filament\Resources\Categories\Tables\CategoriesTable;
use App\Filament\Resources\ChildCategories\Pages\CreateChildCategory;
use App\Filament\Resources\ChildCategories\Pages\EditChildCategory;
use App\Filament\Resources\ChildCategories\Pages\ListChildCategories;
use App\Models\Category;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Child categories (level 3 of the category tree, same table as categories). */
class ChildCategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static ?string $modelLabel = 'child category';

    protected static ?string $pluralModelLabel = 'child categories';

    protected static ?string $slug = 'child-categories';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|\UnitEnum|null $navigationGroup = 'Catalogue';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->childCategories();
    }

    public static function form(Schema $schema): Schema
    {
        return CategoryForm::configure($schema, 3);
    }

    public static function table(Table $table): Table
    {
        return CategoriesTable::configure($table, 3);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListChildCategories::route('/'),
            'create' => CreateChildCategory::route('/create'),
            'edit' => EditChildCategory::route('/{record}/edit'),
        ];
    }
}
