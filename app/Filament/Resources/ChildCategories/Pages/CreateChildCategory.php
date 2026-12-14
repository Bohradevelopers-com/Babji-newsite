<?php

namespace App\Filament\Resources\ChildCategories\Pages;

use App\Filament\Resources\ChildCategories\ChildCategoryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateChildCategory extends CreateRecord
{
    protected static string $resource = ChildCategoryResource::class;
}
