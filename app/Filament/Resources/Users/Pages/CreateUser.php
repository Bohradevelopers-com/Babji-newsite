<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Concerns\HasBackHeaderAction;
use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    use HasBackHeaderAction;

    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return $this->withBackHeaderAction();
    }
}
