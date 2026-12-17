<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Menu extends Model
{
    protected $guarded = [];

    public const CACHE_KEY = 'menus.trees.v3';

    protected static function booted(): void
    {
        static::saving(function (Menu $menu) {
            if (blank($menu->slug) && filled($menu->name)) {
                $menu->slug = Str::slug($menu->name);
            }
        });

        static::saved(fn () => static::flushCache());
        static::deleted(fn () => static::flushCache());
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class)->orderBy('sort')->orderBy('id');
    }

    public function topItems(): HasMany
    {
        return $this->hasMany(MenuItem::class)
            ->whereNull('parent_id')
            ->orderBy('sort')
            ->orderBy('id');
    }

    public static function flushCache(): void
    {
        Cache::forget(static::CACHE_KEY);
        Cache::forget('menus.by_slug');
        Cache::store('array')->forget(static::CACHE_KEY);
        Cache::store('array')->forget('menus.by_slug');
    }

    /**
     * Active tree for a menu slug (top-level items with nested children).
     * Cached as plain arrays (href already resolved) so the default cache store can persist it.
     *
     * @return Collection<int, object>
     */
    public static function tree(string $slug): Collection
    {
        $all = Cache::rememberForever(static::CACHE_KEY, function () {
            $withRefs = ['page', 'category'];

            return static::query()
                ->with(['topItems' => fn ($q) => $q->where('is_active', true)
                    ->with([
                        ...$withRefs,
                        'children' => fn ($c) => $c->where('is_active', true)
                            ->orderBy('sort')
                            ->orderBy('id')
                            ->with($withRefs),
                    ])])
                ->get()
                ->mapWithKeys(fn (Menu $menu) => [
                    $menu->slug => $menu->topItems->map(fn (MenuItem $item) => static::serializeItem($item))->all(),
                ])
                ->all();
        });

        return collect($all[$slug] ?? [])->map(fn (array $row) => static::hydrateItem($row));
    }

    /** @return array<string, mixed> */
    protected static function serializeItem(MenuItem $item): array
    {
        return [
            'title' => $item->title,
            'type' => $item->type,
            'css_class' => $item->css_class,
            'href' => $item->href(),
            'opensInNewTab' => $item->opensInNewTab(),
            'children' => $item->children
                ->map(fn (MenuItem $child) => static::serializeItem($child))
                ->values()
                ->all(),
        ];
    }

    /** @param  array<string, mixed>  $row */
    protected static function hydrateItem(array $row): object
    {
        return (object) [
            'title' => $row['title'] ?? '',
            'type' => $row['type'] ?? 'custom',
            'css_class' => $row['css_class'] ?? null,
            'href' => $row['href'] ?? null,
            'opensInNewTab' => (bool) ($row['opensInNewTab'] ?? false),
            'children' => collect($row['children'] ?? [])->map(fn (array $child) => static::hydrateItem($child)),
        ];
    }
}
