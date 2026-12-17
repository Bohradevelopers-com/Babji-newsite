<?php

namespace App\Filament\Resources\Subscribers\Pages;

use App\Filament\Concerns\HasBackHeaderAction;
use App\Filament\Resources\Subscribers\SubscriberResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSubscriber extends CreateRecord
{
    use HasBackHeaderAction;

    protected static string $resource = SubscriberResource::class;

    protected function getHeaderActions(): array
    {
        return $this->withBackHeaderAction();
    }
}
