<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AttachProductImages extends Command
{
    protected $signature = 'products:attach-images {--map=legacy/product-images.json : Path on the local (private) disk}';

    protected $description = 'Fill products.image and products.gallery from the legacy SKU => files map';

    public function handle(): int
    {
        $map = json_decode((string) Storage::disk('local')->get($this->option('map')), true);

        if (! is_array($map)) {
            $this->error('Image map not found or not valid JSON.');

            return self::FAILURE;
        }

        $public = Storage::disk('public');
        $updated = 0;

        DB::transaction(function () use ($map, $public, &$updated) {
            foreach ($map as $sku => $files) {
                $paths = collect($files)
                    ->map(fn ($file) => 'products/'.$file)
                    ->filter(fn ($path) => $public->exists($path))
                    ->values();

                if ($paths->isEmpty()) {
                    continue;
                }

                $updated += DB::table('products')->where('sku', (string) $sku)->update([
                    'image' => $paths->first(),
                    'gallery' => $paths->count() > 1 ? json_encode($paths->slice(1)->values()->all()) : null,
                ]);
            }
        });

        $this->info("Attached images to {$updated} products.");

        return self::SUCCESS;
    }
}
