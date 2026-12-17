<?php

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Concerns\HasBackHeaderAction;
use App\Filament\Resources\Media\MediaAssetResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMediaAsset extends EditRecord
{
    use HasBackHeaderAction;

    protected static string $resource = MediaAssetResource::class;

    protected function getHeaderActions(): array
    {
        return $this->withBackHeaderAction([DeleteAction::make()]);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $path = $data['path'] ?? null;
        if (is_string($path) && $path !== '') {
            $data['filename'] = basename($path);
            $data['disk'] = $data['disk'] ?? 'public';
        }

        return $data;
    }
}
