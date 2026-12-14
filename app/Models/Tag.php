<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Tag extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        static::saving(function (Tag $tag) {
            if (blank($tag->slug)) {
                $base = Str::slug($tag->name) ?: 'tag';
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->where('id', '!=', $tag->id ?? 0)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $tag->slug = $slug;
            }
        });
    }

    public function products() { return $this->belongsToMany(Product::class); }
}
