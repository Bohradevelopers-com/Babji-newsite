<?php

namespace App\Filament\Resources\ChildCategories\Pages;

use App\Filament\Resources\Categories\Tables\CategoriesTable;
use App\Filament\Resources\ChildCategories\ChildCategoryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditChildCategory extends EditRecord
{
    protected static string $resource = ChildCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [CategoriesTable::guardedDelete(DeleteAction::make())];
    }
}
