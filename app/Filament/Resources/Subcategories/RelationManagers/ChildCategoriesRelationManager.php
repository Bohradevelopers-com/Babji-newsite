<?php

namespace App\Filament\Resources\Subcategories\RelationManagers;

use App\Filament\Resources\Categories\Schemas\CategoryForm;
use App\Filament\Resources\Categories\Tables\CategoriesTable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

/** Child categories of a subcategory, managed on the subcategory's edit page. */
class ChildCategoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'children';

    protected static bool $isLazy = false;

    protected static ?string $title = 'Child categories';

    protected static ?string $modelLabel = 'child category';

    protected static ?string $pluralModelLabel = 'child categories';

    protected static ?string $recordTitleAttribute = 'name';

    public function form(Schema $schema): Schema
    {
        return CategoryForm::configure($schema, 3, false);
    }

    public function table(Table $table): Table
    {
        return CategoriesTable::configure($table, 3, true);
    }
}

