<?php

namespace App\Models;

use App\Support\HomepageContent;
use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $guarded = [];

    protected $casts = ['value' => 'array'];

    protected static function booted(): void
    {
        static::saved(fn () => HomepageContent::flush());
        static::deleted(fn () => HomepageContent::flush());
    }
}
