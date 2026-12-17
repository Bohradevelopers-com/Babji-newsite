<?php

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Concerns\HasBackHeaderAction;
use App\Filament\Resources\Media\MediaAssetResource;
use App\Models\MediaAsset;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateMediaAsset extends CreateRecord
{
    use HasBackHeaderAction;

    protected static string $resource = MediaAssetResource::class;

    protected function getHeaderActions(): array
    {
        return $this->withBackHeaderAction();
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $path = $data['path'] ?? null;
        if (is_string($path) && $path !== '') {
            $data['filename'] = basename($path);
            $data['disk'] = $data['disk'] ?? 'public';
        }

        return $data;
    }

    /**
     * RegistersMediaUploads may already have indexed the path before create;
     * reuse that row instead of violating the unique path constraint.
     */
    protected function handleRecordCreation(array $data): Model
    {
        $path = $data['path'] ?? null;

        if (is_string($path) && $path !== '') {
            return MediaAsset::updateOrCreate(
                ['path' => $path],
                $data
            );
        }

        return static::getModel()::create($data);
    }
}
