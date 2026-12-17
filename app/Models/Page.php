<?php

namespace App\Models;

use App\Concerns\DeletesReplacedMedia;
use App\Support\HomepageContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Page extends Model
{
    use DeletesReplacedMedia;

    /** @var list<string> */
    protected array $mediaColumns = ['hero_image'];

    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public const TEMPLATES = [
        'default' => 'Standard page',
        'contact' => 'Contact form',
        'quote' => 'Quote request',
        'trade' => 'Trade account request',
    ];

    protected static function booted(): void
    {
        static::saving(function (Page $page) {
            if (blank($page->slug) && filled($page->title)) {
                $page->slug = Str::slug($page->title);
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getHeroImageUrlAttribute(): ?string
    {
        return $this->hero_image ? asset('storage/'.$this->hero_image) : null;
    }

    /** Public storefront URL for this CMS page. */
    public function publicUrl(): string
    {
        return url(HomepageContent::pagePath($this->slug));
    }
}
