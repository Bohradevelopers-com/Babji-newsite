<?php

namespace App\Models;

use App\Support\HomepageContent;
use App\Support\MediaLibrary;
use App\Support\SiteContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class SiteSetting extends Model
{
    protected $guarded = [];

    protected $casts = ['value' => 'array'];

    protected static function booted(): void
    {
        static::updating(function (SiteSetting $setting) {
            if (! $setting->isDirty('value')) {
                return;
            }
            $oldRaw = $setting->getRawOriginal('value');
            $oldValue = is_string($oldRaw) ? (json_decode($oldRaw, true) ?? []) : $oldRaw;
            $old = MediaLibrary::imagePathsFrom($oldValue);
            $new = MediaLibrary::imagePathsFrom($setting->value);
            MediaLibrary::deleteMany(array_values(array_diff($old, $new)));
        });

        static::saved(function (SiteSetting $setting) {
            HomepageContent::flush();
            SiteContent::flush();
            MediaLibrary::flushUsageCache();
            static::indexImages($setting->value);
        });
        static::deleted(function () {
            HomepageContent::flush();
            SiteContent::flush();
            MediaLibrary::flushUsageCache();
        });
    }

    /** Walk nested setting arrays and register upload paths that look like stored images. */
    protected static function indexImages(mixed $value): void
    {
        foreach (MediaLibrary::flattenPaths($value) as $path) {
            $normalized = MediaLibrary::normalizePath($path);
            if (! $normalized || str_starts_with($normalized, 'http')) {
                continue;
            }
            $ext = strtolower(pathinfo($normalized, PATHINFO_EXTENSION));
            if (! in_array($ext, MediaLibrary::IMAGE_EXTENSIONS, true)) {
                continue;
            }
            MediaLibrary::register($normalized, 'public', null, Auth::id());
        }
    }
}
