<?php

namespace App\Filament\Resources\Categories\RelationManagers;

use App\Filament\Resources\Categories\Schemas\CategoryForm;
use App\Filament\Resources\Categories\Tables\CategoriesTable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

/** Subcategories of a category, managed on the category's edit page. */
class SubcategoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'children';

    protected static bool $isLazy = false;

    protected static ?string $title = 'Subcategories';

    protected static ?string $modelLabel = 'subcategory';

    protected static ?string $pluralModelLabel = 'subcategories';

    protected static ?string $recordTitleAttribute = 'name';

    public function form(Schema $schema): Schema
    {
        return CategoryForm::configure($schema, 2, false);
    }

    public function table(Table $table): Table
    {
        return CategoriesTable::configure($table, 2, true);
    }
}

