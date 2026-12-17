<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Concerns\HasBackHeaderAction;
use App\Filament\Resources\Categories\CategoryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCategory extends CreateRecord
{
    use HasBackHeaderAction;

    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return $this->withBackHeaderAction();
    }
}
