<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Tag;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Fills the legacy-admin fields added in the "catalogue admin parity" migrations
 * from catalogue.json. It only ever fills EMPTY values (null / 0 / blank), so it is
 * safe to re-run and never overwrites something edited in the admin.
 * The three flag columns can only be switched ON (never off).
 *
 * Usage: php artisan babji:backfill-catalogue D:\Babji.com\babji-import\catalogue.json [--dry-run]
 */
class BackfillCatalogueFields extends Command
{
    protected $signature = 'babji:backfill-catalogue {path : Path to catalogue.json} {--dry-run : Roll everything back at the end}';

    protected $description = 'Backfill segment prices, old price, meta keywords, flags and tags on existing products from catalogue.json';

    public function handle(): int
    {
        $path = $this->argument('path');
        if (! is_file($path)) {
            $this->error("File not found: {$path}");
            return self::FAILURE;
        }
        $data = json_decode(File::get($path), true);
        if (! is_array($data) || ! isset($data['products'])) {
            $this->error('catalogue.json is not valid (needs products).');
            return self::FAILURE;
        }

        $stats = [];
        $bump = function (string $k) use (&$stats) { $stats[$k] = ($stats[$k] ?? 0) + 1; };

        DB::beginTransaction();
        try {
            foreach ($data['products'] as $p) {
                $product = Product::withTrashed()->where('sku', (string) $p['sku'])->first();
                if (! $product) {
                    $bump('legacy products not found in DB');
                    continue;
                }
                $bump('products matched');
                $fill = [];

                foreach (['one' => 'price_segment_1', 'two' => 'price_segment_2', 'three' => 'price_segment_3'] as $key => $col) {
                    $v = (float) ($p['segment_prices'][$key] ?? 0);
                    if ($v > 0 && (float) $product->{$col} <= 0) {
                        $fill[$col] = $v;
                        $bump($col);
                    }
                }

                $old = (float) ($p['old_price'] ?? 0);
                if ($old > 0 && $old > (float) $product->price && (float) $product->old_price <= 0) {
                    $fill['old_price'] = $old;
                    $bump('old_price');
                }

                if (filled($p['meta_keywords'] ?? null) && blank($product->meta_keywords)) {
                    $fill['meta_keywords'] = $p['meta_keywords'];
                    $bump('meta_keywords');
                }
                if (filled($p['seo_title'] ?? null) && blank($product->seo_title)) {
                    $fill['seo_title'] = $p['seo_title'];
                    $bump('meta title (seo_title)');
                }
                if (filled($p['seo_description'] ?? null) && blank($product->seo_description)) {
                    $fill['seo_description'] = Str::limit($p['seo_description'], 500, '');
                    $bump('meta description (seo_description)');
                }
                if (filled($p['description'] ?? null) && blank($product->description)) {
                    $fill['description'] = $p['description'];
                    $bump('description');
                }

                foreach (['new_arrival' => 'is_new_arrival', 'special_offer' => 'is_special_offer', 'stock_clearance' => 'is_stock_clearance'] as $key => $col) {
                    if (! empty($p['flags'][$key]) && ! $product->{$col}) {
                        $fill[$col] = true;
                        $bump($col);
                    }
                }

                if ($fill) {
                    $product->forceFill($fill)->save();
                    $bump('products changed');
                }

                $tagIds = [];
                foreach ((array) ($p['tags'] ?? []) as $name) {
                    $name = trim((string) $name);
                    if ($name === '') {
                        continue;
                    }
                    $tagIds[] = Tag::firstOrCreate(['name' => $name])->id;
                }
                if ($tagIds) {
                    $product->tags()->syncWithoutDetaching($tagIds);
                    $bump('products tagged');
                }
            }

            if ($this->option('dry-run')) {
                DB::rollBack();
                $this->warn('Dry run: everything rolled back.');
            } else {
                DB::commit();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Backfill failed, rolled back: '.$e->getMessage());
            return self::FAILURE;
        }

        $this->table(['What', 'Count'], collect($stats)->map(fn ($v, $k) => [$k, $v])->values()->all());
        $this->line('Not present in catalogue.json (left empty): specifications, policy, mood, views, tags, old price, category show-in-menu / meta keywords.');

        return self::SUCCESS;
    }
}
