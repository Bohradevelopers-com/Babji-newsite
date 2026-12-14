<?php

namespace App\Filament\Resources\ChildCategories\Pages;

use App\Filament\Resources\ChildCategories\ChildCategoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListChildCategories extends ListRecords
{
    protected static string $resource = ChildCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
