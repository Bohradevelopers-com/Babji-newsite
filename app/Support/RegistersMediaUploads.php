<?php

namespace App\Support;

use Filament\Forms\Components\FileUpload;
use Illuminate\Support\Facades\Auth;

/**
 * Hook Filament FileUpload into the Media library index, and delete replaced/removed files.
 */
class RegistersMediaUploads
{
    /**
     * @param  bool  $removeIndex  When false, only delete files from disk (use on MediaAsset.path itself).
     */
    public static function watch(FileUpload $upload, ?string $collection = null, bool $removeIndex = true): FileUpload
    {
        $directory = (string) ($upload->getDirectory() ?? 'uploads');
        $collection ??= MediaLibrary::guessCollection($directory);
        $disk = $upload->getDiskName() ?: 'public';

        return $upload
            ->deleteUploadedFileUsing(function (string $file) use ($disk, $removeIndex): void {
                MediaLibrary::deletePath($file, $disk, $removeIndex);
            })
            ->afterStateUpdated(function ($state, $old) use ($collection, $disk, $removeIndex): void {
                $newPaths = MediaLibrary::flattenPaths($state);
                $oldPaths = MediaLibrary::flattenPaths($old);

                MediaLibrary::deleteMany(array_values(array_diff($oldPaths, $newPaths)), $disk, $removeIndex);
                MediaLibrary::registerMany(
                    $newPaths,
                    $disk,
                    $collection,
                    Auth::id()
                );
            });
    }
}
