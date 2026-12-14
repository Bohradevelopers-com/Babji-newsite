<?php

namespace App\Filament\Resources\Subcategories\Pages;

use App\Filament\Resources\Categories\Tables\CategoriesTable;
use App\Filament\Resources\Subcategories\SubcategoryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSubcategory extends EditRecord
{
    protected static string $resource = SubcategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [CategoriesTable::guardedDelete(DeleteAction::make())];
    }
}
