<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Concerns\HasBackHeaderAction;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Categories\Tables\CategoriesTable;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCategory extends EditRecord
{
    use HasBackHeaderAction;

    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return $this->withBackHeaderAction([
            CategoriesTable::guardedDelete(DeleteAction::make()),
        ]);
    }
}
