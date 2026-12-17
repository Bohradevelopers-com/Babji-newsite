<?php

namespace App\Filament\Resources\Subcategories;

use App\Filament\Resources\Categories\Schemas\CategoryForm;
use App\Filament\Resources\Subcategories\Pages\EditSubcategory;
use App\Filament\Resources\Subcategories\RelationManagers\ChildCategoriesRelationManager;
use App\Models\Category;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

/**
 * Edit page for one subcategory (reached from its category's "Subcategories" tab).
 * It has no menu entry and no list: subcategories are managed under their category.
 */
class SubcategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static ?string $modelLabel = 'subcategory';

    protected static ?string $pluralModelLabel = 'subcategories';

    protected static ?string $slug = 'subcategories';

    protected static ?string $recordTitleAttribute = 'name';

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->canViewCatalogue() ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->canManageCatalogue() ?? false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->canManageCatalogue() ?? false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->canManageCatalogue() ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->subcategories();
    }

    public static function form(Schema $schema): Schema
    {
        return CategoryForm::configure($schema, 2);
    }

    public static function getRelations(): array
    {
        return [
            ChildCategoriesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'edit' => EditSubcategory::route('/{record}/edit'),
        ];
    }
}
