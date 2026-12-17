<?php

namespace App\Concerns;

use App\Support\MediaLibrary;

/**
 * When a model image/file column changes, delete the previous file from disk + media library.
 *
 * @property-read array<int, string> $mediaColumns Single-path columns (e.g. image, logo)
 * @property-read array<int, string> $mediaArrayColumns JSON/array path lists (e.g. gallery)
 */
trait DeletesReplacedMedia
{
    protected static function bootDeletesReplacedMedia(): void
    {
        static::updating(function ($model): void {
            foreach ($model->mediaColumns() as $column) {
                if (! $model->isDirty($column)) {
                    continue;
                }
                $old = $model->getOriginal($column);
                $new = $model->{$column};
                if (filled($old) && $old !== $new) {
                    MediaLibrary::deletePath((string) $old);
                }
            }

            foreach ($model->mediaArrayColumns() as $column) {
                if (! $model->isDirty($column)) {
                    continue;
                }
                $oldRaw = $model->getRawOriginal($column);
                $oldValue = is_string($oldRaw) ? (json_decode($oldRaw, true) ?? []) : $oldRaw;
                $old = MediaLibrary::flattenPaths($oldValue);
                $new = MediaLibrary::flattenPaths($model->{$column});
                MediaLibrary::deleteMany(array_values(array_diff($old, $new)));
            }

            MediaLibrary::flushUsageCache();
        });

        // Do not call static::forceDeleted() here — on models without SoftDeletes that
        // method is not registered and __callStatic re-enters boot (LogicException).
        static::deleted(function ($model): void {
            // Soft-deleted (not force-deleted) rows keep their files on disk.
            if (method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                MediaLibrary::flushUsageCache();

                return;
            }

            $model->purgeMediaFiles();
        });

        static::saved(function (): void {
            MediaLibrary::flushUsageCache();
        });
    }

    protected function purgeMediaFiles(): void
    {
        foreach ($this->mediaColumns() as $column) {
            MediaLibrary::deletePath($this->{$column});
        }
        foreach ($this->mediaArrayColumns() as $column) {
            MediaLibrary::deleteMany($this->{$column});
        }
        MediaLibrary::flushUsageCache();
    }

    /** @return list<string> */
    protected function mediaColumns(): array
    {
        return property_exists($this, 'mediaColumns') ? $this->mediaColumns : [];
    }

    /** @return list<string> */
    protected function mediaArrayColumns(): array
    {
        return property_exists($this, 'mediaArrayColumns') ? $this->mediaArrayColumns : [];
    }
}
