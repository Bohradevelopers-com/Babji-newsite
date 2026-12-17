<?php

namespace App\Filament\Resources\Subscribers\Pages;

use App\Filament\Concerns\HasBackHeaderAction;
use App\Filament\Resources\Subscribers\SubscriberResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSubscriber extends EditRecord
{
    use HasBackHeaderAction;

    protected static string $resource = SubscriberResource::class;

    protected function getHeaderActions(): array
    {
        return $this->withBackHeaderAction([DeleteAction::make()]);
    }
}
