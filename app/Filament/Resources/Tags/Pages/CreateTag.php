<?php

namespace App\Filament\Resources\Tags\Pages;

use App\Filament\Concerns\HasBackHeaderAction;
use App\Filament\Resources\Tags\TagResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTag extends CreateRecord
{
    use HasBackHeaderAction;

    protected static string $resource = TagResource::class;

    protected function getHeaderActions(): array
    {
        return $this->withBackHeaderAction();
    }
}
