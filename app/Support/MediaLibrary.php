<?php

namespace App\Support;

use App\Models\Brand;
use App\Models\Category;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Indexes files on the public disk so every upload appears in the Media admin.
 */
class MediaLibrary
{
    /** Image extensions scanned when syncing the disk. */
    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp', 'avif'];

    public static function register(?string $path, string $disk = 'public', ?string $collection = null, ?int $userId = null): ?MediaAsset
    {
        $path = static::normalizePath($path);
        if ($path === null) {
            return null;
        }

        $storage = Storage::disk($disk);
        if (! $storage->exists($path)) {
            return null;
        }

        $filename = basename($path);
        $mime = null;
        $size = 0;
        try {
            $mime = $storage->mimeType($path);
            $size = (int) $storage->size($path);
        } catch (\Throwable) {
            // Some drivers (or SVG) may not report mime/size reliably.
        }

        return MediaAsset::updateOrCreate(
            ['disk' => $disk, 'path' => $path],
            [
                'filename' => $filename,
                'mime_type' => $mime,
                'size' => $size,
                'collection' => $collection ?: static::guessCollection($path),
                'uploaded_by' => $userId ?? MediaAsset::where('disk', $disk)->where('path', $path)->value('uploaded_by'),
            ]
        );
    }

    /** Register one path or many (FileUpload single / multiple). */
    public static function registerMany(mixed $paths, string $disk = 'public', ?string $collection = null, ?int $userId = null): void
    {
        foreach (static::flattenPaths($paths) as $path) {
            static::register($path, $disk, $collection, $userId);
        }
    }

    /**
     * Delete a stored file and optionally its MediaAsset row.
     * Pass $removeIndex = false when the MediaAsset row itself is being updated (path replace).
     */
    public static function deletePath(?string $path, string $disk = 'public', bool $removeIndex = true): void
    {
        $path = static::normalizePath($path);
        if ($path === null) {
            return;
        }

        try {
            Storage::disk($disk)->delete($path);
        } catch (\Throwable) {
            // File may already be gone.
        }

        if ($removeIndex) {
            MediaAsset::query()->where('disk', $disk)->where('path', $path)->delete();
        }

        static::flushUsageCache();
    }

    /** @param  list<string|null>|string|null  $paths */
    public static function deleteMany(mixed $paths, string $disk = 'public', bool $removeIndex = true): void
    {
        foreach (static::flattenPaths($paths) as $path) {
            static::deletePath($path, $disk, $removeIndex);
        }
    }

    /** Walk the public disk and index image files. Returns how many rows were touched. */
    public static function syncDisk(string $disk = 'public'): int
    {
        $storage = Storage::disk($disk);
        $count = 0;
        foreach ($storage->allFiles() as $path) {
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (! in_array($ext, static::IMAGE_EXTENSIONS, true)) {
                continue;
            }
            if (static::register($path, $disk)) {
                $count++;
            }
        }

        // Drop DB rows whose files were deleted.
        MediaAsset::where('disk', $disk)->orderBy('id')->chunkById(200, function ($chunk) use ($storage) {
            foreach ($chunk as $asset) {
                if (! $storage->exists($asset->path)) {
                    $asset->delete();
                }
            }
        });

        return $count;
    }

    public static function guessCollection(string $path): string
    {
        $first = Str::before($path, '/');

        return match ($first) {
            'products' => 'products',
            'brands' => 'brands',
            'categories' => 'categories',
            'homepage' => 'homepage',
            'pages' => 'pages',
            'media' => 'media',
            default => 'uploads',
        };
    }

    public static function normalizePath(?string $path): ?string
    {
        if (! is_string($path) || $path === '') {
            return null;
        }
        $path = ltrim(str_replace('\\', '/', $path), '/');
        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, 8);
        }
        // Bundled public/images/* files are not on the public disk.
        if (str_starts_with($path, 'images/')) {
            return null;
        }

        return $path;
    }

    /** @return list<string> */
    public static function flattenPaths(mixed $paths): array
    {
        if ($paths === null || $paths === '' || $paths === []) {
            return [];
        }
        if (is_string($paths)) {
            return [$paths];
        }
        if (! is_array($paths)) {
            return [];
        }
        $out = [];
        foreach ($paths as $value) {
            if (is_string($value) && $value !== '') {
                $out[] = $value;
            } elseif (is_array($value)) {
                $out = array_merge($out, static::flattenPaths($value));
            }
        }

        return $out;
    }

    /** Image upload paths only (skips URLs and non-image strings). */
    public static function imagePathsFrom(mixed $value): array
    {
        $out = [];
        foreach (static::flattenPaths($value) as $path) {
            $normalized = static::normalizePath($path);
            if (! $normalized || str_starts_with($normalized, 'http')) {
                continue;
            }
            $ext = strtolower(pathinfo($normalized, PATHINFO_EXTENSION));
            if (! in_array($ext, static::IMAGE_EXTENSIONS, true)) {
                continue;
            }
            $out[] = $normalized;
        }

        return array_values(array_unique($out));
    }

    /** Every storage path currently referenced by the live site / CMS. */
    public static function usedPaths(): array
    {
        return Cache::remember('media.used_paths', 600, function () {
            $paths = [];

            // FQCN inside the method avoids circular autoload while models boot the DeletesReplacedMedia trait.
            foreach (Product::query()->where(function ($q) {
                $q->whereNotNull('image')->orWhereNotNull('gallery');
            })->get(['image', 'gallery']) as $product) {
                $paths = array_merge($paths, static::imagePathsFrom($product->image), static::imagePathsFrom($product->gallery));
            }
            foreach (Page::query()->get(['hero_image', 'content']) as $page) {
                $paths = array_merge($paths, static::imagePathsFrom($page->hero_image));
                // Inline images in page HTML / TipTap HTML (src="/storage/…")
                if (is_string($page->content) && preg_match_all('/storage\/([^"\'\s>]+)/', $page->content, $m)) {
                    foreach ($m[1] as $p) {
                        $paths = array_merge($paths, static::imagePathsFrom($p));
                    }
                }
            }
            foreach (Brand::query()->whereNotNull('logo')->get(['logo']) as $brand) {
                $paths = array_merge($paths, static::imagePathsFrom($brand->logo));
            }
            foreach (Category::query()->whereNotNull('image')->get(['image']) as $category) {
                $paths = array_merge($paths, static::imagePathsFrom($category->image));
            }
            foreach (Testimonial::query()->whereNotNull('avatar')->get(['avatar']) as $testimonial) {
                $paths = array_merge($paths, static::imagePathsFrom($testimonial->avatar));
            }
            foreach (SiteSetting::query()->get(['value']) as $setting) {
                $paths = array_merge($paths, static::imagePathsFrom($setting->value));
            }

            return array_fill_keys(array_values(array_unique($paths)), true);
        });
    }

    public static function flushUsageCache(): void
    {
        Cache::forget('media.used_paths');
        Cache::store('array')->forget('media.used_paths');
    }

    public static function isInUse(?string $path): bool
    {
        $path = static::normalizePath($path);
        if ($path === null) {
            return false;
        }

        return isset(static::usedPaths()[$path]);
    }
}
