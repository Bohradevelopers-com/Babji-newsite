<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Concerns\HasBackHeaderAction;
use App\Filament\Resources\Products\Pages\Concerns\SyncsProductCategories;
use App\Filament\Resources\Products\ProductResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    use HasBackHeaderAction;
    use SyncsProductCategories;

    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return $this->withBackHeaderAction();
    }

    protected function afterCreate(): void
    {
        $this->syncCategoryChain();
    }
}
