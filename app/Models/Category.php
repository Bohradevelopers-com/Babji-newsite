<?php

namespace App\Models;

use App\Concerns\DeletesReplacedMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * One table, three levels: category (parent_id null) -> subcategory -> child category.
 */
class Category extends Model
{
    use DeletesReplacedMedia;

    /** @var list<string> */
    protected array $mediaColumns = ['image'];

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean', 'show_in_menu' => 'boolean'];

    protected static function booted(): void
    {
        static::saved(fn () => static::flushMenuCache());
        static::deleted(fn () => static::flushMenuCache());
    }

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort');
    }

    public function products()
    {
        return $this->belongsToMany(Product::class);
    }

    /** Categories visible on the storefront (active). */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public static function flushMenuCache(): void
    {
        Cache::forget('category.menu.1');
        Cache::forget('category.menu.0');
        Cache::forget('category.storefront_product_counts');
        Cache::forget('sitemap.xml');
        Cache::store('array')->forget('category.menu.1');
        Cache::store('array')->forget('category.menu.0');
        Cache::store('array')->forget('category.storefront_product_counts');
        Cache::store('array')->forget('sitemap.xml');
    }

    /**
     * Active categories flagged "Show in menu", as a nested tree (categories with their
     * subcategories) for the header menu and the product filters.
     * Persisted as plain arrays so the default cache store can keep it across requests.
     * Empty categories (no active products in self or descendants) are omitted by default.
     *
     * @return Collection<int, object{id:int,name:string,slug:string,children:Collection}>
     */
    public static function menuTree(bool $onlyInMenu = true, bool $hideEmpty = true): Collection
    {
        $key = 'category.menu.'.(int) $onlyInMenu;

        $rows = Cache::rememberForever($key, function () use ($onlyInMenu) {
            $filter = fn ($q) => $onlyInMenu
                ? $q->where('is_active', true)->where('show_in_menu', true)
                : $q->where('is_active', true);

            return static::query()->topLevel()
                ->tap($filter)
                ->with([
                    'children' => fn ($q) => $q->tap($filter)->orderBy('sort')->orderBy('name')
                        ->with(['children' => fn ($c) => $c->tap($filter)->orderBy('sort')->orderBy('name')]),
                ])
                ->orderBy('sort')->orderBy('name')
                ->get(['id', 'name', 'slug', 'parent_id', 'sort'])
                ->map(fn (Category $cat) => static::serializeMenuNode($cat))
                ->all();
        });

        $tree = collect($rows)->map(fn (array $row) => static::hydrateMenuNode($row));

        if (! $hideEmpty) {
            return $tree;
        }

        return static::withoutEmptyMenuNodes($tree, static::storefrontProductCounts());
    }

    /**
     * Unique active product counts per category (self + descendants).
     *
     * @param  (callable(Builder): mixed)|null  $constrainProducts
     * @return Collection<int, int>
     */
    public static function storefrontProductCounts(?callable $constrainProducts = null): Collection
    {
        if ($constrainProducts === null) {
            /** @var array<int|string, int> $cached */
            $cached = Cache::remember(
                'category.storefront_product_counts',
                now()->addMinutes(5),
                fn () => static::computeStorefrontProductCounts(null)->all()
            );

            return collect($cached)->mapWithKeys(
                fn (mixed $count, mixed $id): array => [(int) $id => (int) $count]
            );
        }

        return static::computeStorefrontProductCounts($constrainProducts);
    }

    /**
     * Drop menu nodes that have no matching products in themselves or descendants.
     *
     * @param  Collection<int, object{id:int,name:string,slug:string,children:Collection}>  $tree
     * @param  Collection<int, int>  $counts
     * @return Collection<int, object{id:int,name:string,slug:string,children:Collection}>
     */
    public static function withoutEmptyMenuNodes(Collection $tree, Collection $counts): Collection
    {
        return $tree
            ->map(function (object $node) use ($counts) {
                $children = static::withoutEmptyMenuNodes($node->children, $counts);
                $count = (int) $counts->get($node->id, 0);

                if ($count < 1 && $children->isEmpty()) {
                    return null;
                }

                return (object) [
                    'id' => $node->id,
                    'name' => $node->name,
                    'slug' => $node->slug,
                    'children' => $children,
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * @param  (callable(Builder): mixed)|null  $constrainProducts
     * @return Collection<int, int>
     */
    protected static function computeStorefrontProductCounts(?callable $constrainProducts): Collection
    {
        $parentById = static::query()->toBase()->pluck('parent_id', 'id');

        /** @var array<int, list<int>> $childrenByParent */
        $childrenByParent = [];
        foreach ($parentById as $id => $parentId) {
            if ($parentId !== null) {
                $childrenByParent[(int) $parentId][] = (int) $id;
            }
        }

        /** @var array<int, list<int>> $selfAndDescendants */
        $selfAndDescendants = [];
        $collect = function (int $id) use (&$collect, &$selfAndDescendants, $childrenByParent): array {
            if (isset($selfAndDescendants[$id])) {
                return $selfAndDescendants[$id];
            }

            $ids = [$id];
            foreach ($childrenByParent[$id] ?? [] as $childId) {
                array_push($ids, ...$collect($childId));
            }

            return $selfAndDescendants[$id] = $ids;
        };

        foreach ($parentById->keys() as $id) {
            $collect((int) $id);
        }

        $productIds = Product::query()->active()->select('id');
        if ($constrainProducts !== null) {
            $constrainProducts($productIds);
        }

        /** @var array<int, array<int, true>> $productsByCategory */
        $productsByCategory = [];
        foreach (
            DB::table('category_product')
                ->whereIn('product_id', $productIds)
                ->select(['category_id', 'product_id'])
                ->get() as $row
        ) {
            $productsByCategory[(int) $row->category_id][(int) $row->product_id] = true;
        }

        $counts = [];
        foreach ($parentById->keys() as $id) {
            $productSet = [];
            foreach ($selfAndDescendants[(int) $id] ?? [(int) $id] as $categoryId) {
                foreach ($productsByCategory[$categoryId] ?? [] as $productId => $_) {
                    $productSet[$productId] = true;
                }
            }
            $counts[(int) $id] = count($productSet);
        }

        return collect($counts);
    }

    /** @return array<string, mixed> */
    protected static function serializeMenuNode(Category $cat): array
    {
        return [
            'id' => $cat->id,
            'name' => $cat->name,
            'slug' => $cat->slug,
            'children' => $cat->children
                ->map(fn (Category $child) => static::serializeMenuNode($child))
                ->values()
                ->all(),
        ];
    }

    /** @param  array<string, mixed>  $row */
    protected static function hydrateMenuNode(array $row): object
    {
        return (object) [
            'id' => $row['id'],
            'name' => $row['name'],
            'slug' => $row['slug'],
            'children' => collect($row['children'] ?? [])->map(fn (array $child) => static::hydrateMenuNode($child)),
        ];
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
