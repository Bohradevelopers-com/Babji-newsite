<?php

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Resources\Media\MediaAssetResource;
use App\Support\MediaLibrary;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListMediaAssets extends ListRecords
{
    protected static string $resource = MediaAssetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncFromDisk')
                ->label('Sync from disk')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->action(function (): void {
                    $count = MediaLibrary::syncDisk();

                    Notification::make()
                        ->success()
                        ->title('Media synced')
                        ->body("Indexed {$count} image(s) from the public disk.")
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
