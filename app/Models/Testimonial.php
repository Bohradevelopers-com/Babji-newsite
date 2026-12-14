<?php

namespace App\Models;

use App\Support\HomepageContent;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    protected $guarded = [];

    protected $casts = ['highlight' => 'boolean', 'is_active' => 'boolean', 'stars' => 'integer'];

    protected static function booted(): void
    {
        static::saved(fn () => HomepageContent::flush());
        static::deleted(fn () => HomepageContent::flush());
    }
}
