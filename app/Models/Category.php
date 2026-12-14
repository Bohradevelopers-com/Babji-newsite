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
