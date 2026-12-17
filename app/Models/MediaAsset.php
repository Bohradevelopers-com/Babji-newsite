<?php

namespace App\Models;

use App\Support\MediaLibrary;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class MediaAsset extends Model
{
    protected $guarded = [];

    protected $casts = [
        'size' => 'integer',
    ];

    protected static function booted(): void
    {
        // Deleting a library row (single or bulk) also removes the file from disk.
        static::deleting(function (MediaAsset $asset): void {
            MediaLibrary::deletePath($asset->path, $asset->disk ?: 'public', removeIndex: false);
        });
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }

    public function getHumanSizeAttribute(): string
    {
        $bytes = (int) $this->size;
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 1).' KB';
        }

        return round($bytes / 1048576, 1).' MB';
    }

    public function getIsImageAttribute(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }
}
