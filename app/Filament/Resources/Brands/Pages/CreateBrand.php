<?php

namespace App\Filament\Resources\Brands\Pages;

use App\Filament\Concerns\HasBackHeaderAction;
use App\Filament\Resources\Brands\BrandResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBrand extends CreateRecord
{
    use HasBackHeaderAction;

    protected static string $resource = BrandResource::class;

    protected function getHeaderActions(): array
    {
        return $this->withBackHeaderAction();
    }
}
