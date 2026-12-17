<?php

namespace App\Console\Commands;

use App\Support\MediaLibrary;
use Illuminate\Console\Command;

class SyncMediaCommand extends Command
{
    protected $signature = 'media:sync {--disk=public : Storage disk to scan}';

    protected $description = 'Index image files on a storage disk into the media_assets table';

    public function handle(): int
    {
        $disk = (string) $this->option('disk');
        $count = MediaLibrary::syncDisk($disk);

        $this->info("Synced {$count} image(s) from the [{$disk}] disk.");

        return self::SUCCESS;
    }
}
