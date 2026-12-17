<?php

namespace App\Console\Commands;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Imports the legacy babji.com catalogue (catalogue.json) into the new schema.
 *
 * Idempotent: categories and brands are matched on legacy_id, products on sku.
 * Re-running updates data fields but keeps existing slugs and never detaches
 * categories that were added later in the admin (sync without detaching).
 *
 * legacy_id scheme (numeric, so it works with an integer column):
 *   categories     = old category id            (e.g. 3, 5, 9 ...)
 *   subcategories  = 1000 + old subcategory id  (e.g. 1005, 1006, 1007)
 *   brands         = old partner id
 *   products       = old products.id (page "data-id"), null when unknown
 *
 * Usage:
 *   php artisan babji:import D:\Babji.com\babji-import\catalogue.json --images=D:\Babji.com\babji-import\images
 *   php artisan babji:import catalogue.json --dry-run
 *   php artisan babji:import catalogue.json --skip-inferred-brands
 *   php artisan babji:import catalogue.json --use-suggested-categories
 */
class ImportLegacyCatalogue extends Command
{
    protected $signature = 'babji:import
        {path : Path to catalogue.json}
        {--images= : Folder holding products/, brands/, categories/ to copy into the public disk}
        {--skip-inferred-brands : Ignore brand links that were guessed from product names}
        {--use-suggested-categories : Also link products the live site left uncategorised to keyword-guessed categories (rough, review afterwards)}
        {--dry-run : Do everything inside a transaction, then roll back}';

    protected $description = 'Import the legacy Babji catalogue (categories, brands, products) from catalogue.json';

    /** @var array<string,int> */
    private array $stats = [];

    public function handle(): int
    {
        $path = $this->argument('path');
        if (! is_file($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }

        $data = json_decode(File::get($path), true);
        if (! is_array($data) || ! isset($data['categories'], $data['brands'], $data['products'])) {
            $this->error('catalogue.json is not valid (needs categories, brands, products).');

            return self::FAILURE;
        }

        $skipInferred = (bool) $this->option('skip-inferred-brands');
        $useSuggested = (bool) $this->option('use-suggested-categories');
        $sidecar = [];

        DB::beginTransaction();
        try {
            $categoryIds = $this->importCategories($data['categories']);
            $brandIds = $this->importBrands($data['brands']);
            $sidecar = $this->importProducts($data['products'], $categoryIds, $brandIds, $skipInferred, $useSuggested);

            if ($this->option('dry-run')) {
                DB::rollBack();
                $this->warn('Dry run: everything rolled back.');
            } else {
                DB::commit();
                Category::flushMenuCache();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Import failed, rolled back: '.$e->getMessage());

            return self::FAILURE;
        }

        if (! $this->option('dry-run')) {
            // The products table has no images column yet (media library comes later).
            // Keep a sku => [files] map so images can be attached afterwards.
            Storage::disk('local')->put('legacy/product-images.json', json_encode($sidecar, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            $this->line('Image map written to storage/app/private/legacy/product-images.json');

            if ($dir = $this->option('images')) {
                $this->copyImages(rtrim($dir, '/\\'));
            }
        }

        $this->newLine();
        $this->table(['What', 'Count'], collect($this->stats)->map(fn ($v, $k) => [$k, $v])->values()->all());
        $this->info('Totals now in DB: categories='.Category::count()
            .' brands='.Brand::count()
            .' products='.Product::count());

        return self::SUCCESS;
    }

    private function importCategories(array $items): array
    {
        $map = []; // legacy_id => id
        foreach ($items as $c) {
            $existing = Category::where('legacy_id', $c['legacy_id'])->first();
            $attrs = [
                'name' => $c['name'],
                'image' => ! empty($c['image']) ? 'categories/'.$c['image'] : null,
                'description' => $c['description'] ?? null,
                'seo_title' => $c['seo_title'] ?? null,
                'seo_description' => isset($c['seo_description']) ? Str::limit($c['seo_description'], 500, '') : null,
                'sort' => $c['sort'] ?? 0,
                'is_active' => true,
                'legacy_id' => $c['legacy_id'],
            ];
            if ($existing) {
                $existing->update($attrs);
                $model = $existing;
                $this->bump('categories updated');
            } else {
                $attrs['slug'] = $this->uniqueSlug(Category::class, $c['slug'] ?: $c['name']);
                $model = Category::create($attrs);
                $this->bump('categories created');
            }
            $map[$c['legacy_id']] = $model->id;
        }

        // Second pass: parents (subcategories point at their category).
        foreach ($items as $c) {
            $parentId = ! empty($c['parent_legacy_id']) ? ($map[$c['parent_legacy_id']] ?? null) : null;
            Category::whereKey($map[$c['legacy_id']])->update(['parent_id' => $parentId]);
        }

        return $map;
    }

    private function importBrands(array $items): array
    {
        $map = [];
        foreach ($items as $b) {
            $existing = Brand::where('legacy_id', $b['legacy_id'])->first();
            $attrs = [
                'name' => $b['name'],
                'logo' => ! empty($b['logo']) ? 'brands/'.$b['logo'] : null,
                'description' => $b['description'] ?? null,
                'is_featured' => true, // all of them are shown in the live site's brand carousel
                'sort' => $b['sort'] ?? 0,
                'legacy_id' => $b['legacy_id'],
            ];
            if ($existing) {
                $existing->update($attrs);
                $model = $existing;
                $this->bump('brands updated');
            } else {
                $attrs['slug'] = $this->uniqueSlug(Brand::class, $b['slug'] ?: $b['name']);
                $model = Brand::create($attrs);
                $this->bump('brands created');
            }
            $map[$b['legacy_id']] = $model->id;
        }

        return $map;
    }

    private function importProducts(array $items, array $categoryIds, array $brandIds, bool $skipInferred, bool $useSuggested = false): array
    {
        $sidecar = [];
        foreach ($items as $p) {
            $sku = (string) $p['sku'];

            // "price" is the current price; "old_price" is the optional strike-through price.
            $price = (float) $p['price'];
            $oldPrice = (isset($p['old_price']) && (float) $p['old_price'] > $price) ? (float) $p['old_price'] : null;

            $qty = (int) ($p['stock_qty'] ?? 0);

            $brandId = null;
            if (! empty($p['brand_legacy_id'])) {
                $inferred = ($p['brand_source'] ?? '') === 'name';
                if (! ($inferred && $skipInferred)) {
                    $brandId = $brandIds[$p['brand_legacy_id']] ?? null;
                }
            }

            $attrs = [
                'brand_id' => $brandId,
                'name' => $p['name'],
                'short_description' => $p['short_description'] ?? null,
                'description' => $p['description'] ?? null,
                'price' => $price,
                'old_price' => $oldPrice,
                'price_segment_1' => ($p['segment_prices']['one'] ?? 0) > 0 ? $p['segment_prices']['one'] : null,
                'price_segment_2' => ($p['segment_prices']['two'] ?? 0) > 0 ? $p['segment_prices']['two'] : null,
                'price_segment_3' => ($p['segment_prices']['three'] ?? 0) > 0 ? $p['segment_prices']['three'] : null,
                'meta_keywords' => $p['meta_keywords'] ?? null,
                'is_new_arrival' => (bool) ($p['flags']['new_arrival'] ?? false),
                'is_special_offer' => (bool) ($p['flags']['special_offer'] ?? false),
                'is_stock_clearance' => (bool) ($p['flags']['stock_clearance'] ?? false),
                'show_price' => $price > 0,
                'show_old_price' => $oldPrice !== null,
                'show_price_segment_1' => ($p['segment_prices']['one'] ?? 0) > 0,
                'show_price_segment_2' => ($p['segment_prices']['two'] ?? 0) > 0,
                'show_price_segment_3' => ($p['segment_prices']['three'] ?? 0) > 0,
                'cost_price' => null,
                'stock_qty' => $qty,
                'manage_stock' => true,
                'stock_status' => $qty > 0 ? 'in_stock' : 'out_of_stock',
                'unit' => $p['unit'] ?? null,
                'weight' => null,
                'is_active' => true,
                'is_featured' => (bool) ($p['is_featured'] ?? false),
                'seo_title' => $p['seo_title'] ?? null,
                'seo_description' => isset($p['seo_description']) ? Str::limit($p['seo_description'], 500, '') : null,
                'legacy_id' => $p['legacy_id'] ?? null,
            ];

            $product = Product::withTrashed()->where('sku', $sku)->first();
            if ($product) {
                // Re-import must not wipe the legacy-admin fields that were filled in or edited since.
                $product->update($attrs);
                $this->bump('products updated');
            } else {
                $attrs['sku'] = $sku;
                $attrs['slug'] = $this->uniqueSlug(Product::class, $p['slug'] ?: $p['name']);
                $product = Product::create($attrs);
                $this->bump('products created');
            }

            $legacyCategoryIds = $p['category_legacy_ids'] ?? [];
            if (! $legacyCategoryIds && $useSuggested) {
                $legacyCategoryIds = $p['suggested_category_legacy_ids'] ?? [];
            }
            $ids = collect($legacyCategoryIds)
                ->map(fn ($lid) => $categoryIds[$lid] ?? null)
                ->filter()->unique()->values()->all();
            if ($ids) {
                $product->categories()->syncWithoutDetaching($ids);
                $this->bump('products with categories');
            } else {
                $this->bump('products without category');
            }
            $brandId ? $this->bump('products with brand') : $this->bump('products without brand');

            if (! empty($p['images'])) {
                $sidecar[$sku] = $p['images'];
                $this->bump('products with images');
            }
        }

        return $sidecar;
    }

    private function copyImages(string $dir): void
    {
        $disk = Storage::disk('public');
        foreach (['categories', 'brands', 'products'] as $folder) {
            $src = $dir.DIRECTORY_SEPARATOR.$folder;
            if (! is_dir($src)) {
                $this->warn("Skipping images/{$folder}: not found");

                continue;
            }
            $n = 0;
            foreach (File::files($src) as $file) {
                $target = $folder.'/'.$file->getFilename();
                if (! $disk->exists($target) || $disk->size($target) !== $file->getSize()) {
                    $stream = fopen($file->getPathname(), 'r');
                    $disk->put($target, $stream);
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
                $n++;
            }
            $this->info("Images {$folder}: {$n} files in storage/app/public/{$folder}");
        }
    }

    /** Unique slug for the model's table, suffixing -2, -3 ... when taken. */
    private function uniqueSlug(string $modelClass, string $base): string
    {
        $slug = Str::slug($base) ?: 'item';
        $candidate = $slug;
        $i = 2;
        $query = fn () => $modelClass === Product::class
            ? $modelClass::withTrashed()
            : $modelClass::query();
        while ($query()->where('slug', $candidate)->exists()) {
            $candidate = $slug.'-'.$i++;
        }

        return $candidate;
    }

    private function bump(string $key): void
    {
        $this->stats[$key] = ($this->stats[$key] ?? 0) + 1;
    }
}
