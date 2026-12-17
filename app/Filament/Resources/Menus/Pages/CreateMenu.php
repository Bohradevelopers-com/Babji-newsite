<?php

namespace App\Filament\Resources\Menus\Pages;

use App\Filament\Concerns\HasBackHeaderAction;
use App\Filament\Resources\Menus\MenuResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMenu extends CreateRecord
{
    use HasBackHeaderAction;

    protected static string $resource = MenuResource::class;

    protected function getHeaderActions(): array
    {
        return $this->withBackHeaderAction();
    }
}
