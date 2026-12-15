<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One table, three levels: category (parent_id null) -> subcategory -> child category.
 */
class Category extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean', 'show_in_menu' => 'boolean'];

    public function parent() { return $this->belongsTo(Category::class, 'parent_id'); }
    public function children() { return $this->hasMany(Category::class, 'parent_id')->orderBy('sort'); }
    public function products() { return $this->belongsToMany(Product::class); }

    /** Categories visible on the storefront (active). */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Active categories flagged "Show in menu", as a nested tree (categories with their
     * subcategories) for the header menu and the product filters. Memoised per request.
     *
     * @return \Illuminate\Support\Collection<int, Category>
     */
    public static function menuTree(bool $onlyInMenu = true): \Illuminate\Support\Collection
    {
        // Per-request memo (array store is fresh for every request / app instance).
        return \Illuminate\Support\Facades\Cache::store('array')->rememberForever('category.menu.'.(int) $onlyInMenu, function () use ($onlyInMenu) {
            $filter = fn ($q) => $onlyInMenu ? $q->where('is_active', true)->where('show_in_menu', true) : $q->where('is_active', true);
            return static::query()->topLevel()
                ->tap($filter)
                ->with(['children' => fn ($q) => $q->tap($filter)->orderBy('sort')->orderBy('name')])
                ->orderBy('sort')->orderBy('name')
                ->get();
        });
    }

    /** This category's id plus the ids of everything below it. */
    public function selfAndDescendantIds(): array
    {
        $ids = [$this->id];
        $frontier = [$this->id];
        while ($frontier && count($ids) < 500) {
            $frontier = static::whereIn('parent_id', $frontier)->pluck('id')->all();
            $ids = array_merge($ids, $frontier);
        }

        return array_values(array_unique($ids));
    }

    /** Top-level categories. */
    public function scopeTopLevel(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    /** Subcategories: their parent is a top-level category. */
    public function scopeSubcategories(Builder $query): Builder
    {
        return $query->whereHas('parent', fn (Builder $q) => $q->whereNull('parent_id'));
    }

    /** Child categories: their parent is itself a subcategory. */
    public function scopeChildCategories(Builder $query): Builder
    {
        return $query->whereHas('parent', fn (Builder $q) => $q->whereNotNull('parent_id'));
    }

    /** 1 = category, 2 = subcategory, 3 = child category. */
    public function getLevelAttribute(): int
    {
        $level = 1;
        $node = $this;
        while ($node->parent_id && ($node = $node->parent)) {
            $level++;
            if ($level > 5) {
                break;
            }
        }

        return $level;
    }
}


