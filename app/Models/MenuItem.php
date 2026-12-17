<?php

namespace App\Models;

use App\Support\HomepageContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    public const TYPES = [
        'custom' => 'Custom Link',
        'page' => 'Select Page',
        'category' => 'Select Category',
        'none' => 'No Link (Dropdown Parent)',
    ];

    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'sort' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Menu::flushCache());
        static::deleted(fn () => Menu::flushCache());
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort')->orderBy('id');
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function href(): ?string
    {
        return match ($this->type) {
            'none' => null,
            'page' => $this->page
                ? HomepageContent::pagePath($this->page->slug)
                : null,
            'category' => $this->category
                ? route('products.index', ['category' => $this->category->slug], absolute: false)
                : null,
            default => $this->resolveCustomUrl((string) ($this->url ?? '')),
        };
    }

    public function opensInNewTab(): bool
    {
        return ($this->target ?? '_self') === '_blank';
    }

    /** Same-site links stay relative so APP_URL / localhost never get baked into menus. */
    protected function resolveCustomUrl(string $url): string
    {
        if ($url === '') {
            return '/';
        }
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://') || str_starts_with($url, 'mailto:') || str_starts_with($url, 'tel:') || str_starts_with($url, '#')) {
            return $url;
        }

        return str_starts_with($url, '/') ? $url : '/'.$url;
    }
}
