<?php

namespace App\Filament\Resources\Inquiries\Pages;

use App\Filament\Concerns\HasBackHeaderAction;
use App\Filament\Resources\Inquiries\InquiryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditInquiry extends EditRecord
{
    use HasBackHeaderAction;

    protected static string $resource = InquiryResource::class;

    protected function getHeaderActions(): array
    {
        return $this->withBackHeaderAction([DeleteAction::make()]);
    }
}
