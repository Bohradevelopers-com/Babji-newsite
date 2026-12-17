<?php

namespace App\Support;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tag;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Product CSV template / import / export helpers.
 * Import rule: match by SKU; non-empty CSV cells overwrite; empty cells leave the DB value.
 * New brands/categories are created only when $createMissingBrandsAndCategories is true
 * (admin import asks first). Tags are still created when named values do not exist yet.
 */
class ProductCsv
{
    /** Columns used for downloadable template + import (stable header names). */
    public const TEMPLATE_HEADERS = [
        'sku',
        'name',
        'brand',
        'category',
        'subcategory',
        'child_category',
        'price',
        'old_price',
        'price_segment_1',
        'price_segment_2',
        'price_segment_3',
        'show_price',
        'show_old_price',
        'show_price_segment_1',
        'show_price_segment_2',
        'show_price_segment_3',
        'stock_qty',
        'unit',
        'is_active',
        'cart_enabled',
        'is_featured',
        'is_new_arrival',
        'is_special_offer',
        'is_stock_clearance',
        'mood',
        'tags',
        'specifications',
        'seo_title',
        'meta_keywords',
        'seo_description',
    ];

    public static function templateRows(): array
    {
        return [
            self::TEMPLATE_HEADERS,
            [
                'SAMPLE-SKU-001',
                'Sample Product Name',
                'Brand Name',
                'Furniture Fittings',
                'Hinges',
                'Concealed Hinges',
                '48.00',
                '60.00',
                '',
                '',
                '',
                'Yes',
                'Yes',
                'No',
                'No',
                'No',
                '100',
                'PKT',
                'Yes',
                'No',
                'No',
                'Yes',
                'No',
                'No',
                'sell',
                'hinge, hardware',
                'Steel | 08 Inch',
                '',
                '',
                '',
            ],
        ];
    }

    /**
     * @return array{updated:int, created:int, skipped:int, errors:list<string>}
     */
    public static function import(UploadedFile $file, bool $createMissingBrandsAndCategories = false): array
    {
        $updated = 0;
        $created = 0;
        $skipped = 0;
        $errors = [];

        foreach (static::readRows($file) as $rowNum => $data) {
            $sku = $data['sku'] ?? '';
            if ($sku === '') {
                $skipped++;
                $errors[] = "Row {$rowNum}: missing SKU — skipped.";

                continue;
            }

            $product = Product::withTrashed()->where('sku', $sku)->first();
            $isNew = ! $product;
            if ($isNew) {
                $product = new Product(['sku' => $sku]);
                if (($data['name'] ?? '') === '') {
                    $skipped++;
                    $errors[] = "Row {$rowNum}: new SKU {$sku} needs a name — skipped.";

                    continue;
                }
            }

            $brandId = null;
            if (! empty($data['brand'])) {
                try {
                    $brandId = static::resolveBrand($data['brand'], $createMissingBrandsAndCategories)->id;
                } catch (\InvalidArgumentException $e) {
                    $skipped++;
                    $errors[] = "Row {$rowNum} ({$sku}): ".$e->getMessage();

                    continue;
                }
            }

            $categoryIds = null;
            if (static::rowHasCategoryValues($data)) {
                try {
                    $categoryIds = static::resolveCategoryChainIds($data, $createMissingBrandsAndCategories);
                } catch (\InvalidArgumentException $e) {
                    $skipped++;
                    $errors[] = "Row {$rowNum} ({$sku}): ".$e->getMessage();

                    continue;
                }
            }

            $fields = [
                'name' => 'string',
                'price' => 'decimal',
                'old_price' => 'decimal',
                'price_segment_1' => 'decimal',
                'price_segment_2' => 'decimal',
                'price_segment_3' => 'decimal',
                'show_price' => 'bool',
                'show_old_price' => 'bool',
                'show_price_segment_1' => 'bool',
                'show_price_segment_2' => 'bool',
                'show_price_segment_3' => 'bool',
                'stock_qty' => 'int',
                'unit' => 'string',
                'is_active' => 'bool',
                'cart_enabled' => 'bool',
                'is_featured' => 'bool',
                'is_new_arrival' => 'bool',
                'is_special_offer' => 'bool',
                'is_stock_clearance' => 'bool',
                'mood' => 'mood',
                'seo_title' => 'string',
                'meta_keywords' => 'string',
                'seo_description' => 'string',
            ];

            foreach ($fields as $field => $type) {
                if (! array_key_exists($field, $data) || $data[$field] === '') {
                    continue; // empty = do nothing
                }
                $product->{$field} = match ($type) {
                    'bool' => static::toBool($data[$field]),
                    'decimal' => (float) str_replace([',', ' '], '', $data[$field]),
                    'int' => (int) $data[$field],
                    'mood' => static::toMood($data[$field]),
                    default => $data[$field],
                };
            }

            if ($brandId !== null) {
                $product->brand_id = $brandId;
            }

            if (array_key_exists('specifications', $data) && $data['specifications'] !== '') {
                $product->specifications = array_values(array_filter(array_map('trim', explode('|', $data['specifications']))));
            }

            if ($isNew && blank($product->slug)) {
                $product->slug = Str::slug($product->name).'-'.Str::lower(Str::random(4));
            }

            try {
                $product->save();
                if ($product->trashed()) {
                    $product->restore();
                }
            } catch (\Throwable $e) {
                $skipped++;
                $errors[] = "Row {$rowNum} ({$sku}): ".$e->getMessage();

                continue;
            }

            if ($categoryIds !== null) {
                $product->categories()->sync($categoryIds);
            }

            if (array_key_exists('tags', $data) && $data['tags'] !== '') {
                $tagIds = [];
                foreach (array_filter(array_map('trim', explode(',', $data['tags']))) as $tagName) {
                    $tagIds[] = static::findOrCreateTag($tagName)->id;
                }
                $product->tags()->sync($tagIds);
            }

            $isNew ? $created++ : $updated++;
        }

        Category::flushMenuCache();

        return compact('updated', 'created', 'skipped', 'errors');
    }

    /**
     * Brands and category paths that would be created if creation is allowed.
     *
     * @return array{new_brands: list<string>, new_categories: list<string>}
     */
    public static function previewMissingBrandsAndCategories(UploadedFile $file): array
    {
        $brands = [];
        $categories = [];

        foreach (static::readRows($file) as $data) {
            $brandName = trim((string) ($data['brand'] ?? ''));
            if ($brandName !== '' && static::findBrand($brandName) === null) {
                $brands[Str::lower($brandName)] = $brandName;
            }

            foreach (static::missingCategoryPaths($data) as $path) {
                $categories[Str::lower($path)] = $path;
            }
        }

        return [
            'new_brands' => array_values($brands),
            'new_categories' => array_values($categories),
        ];
    }

    /**
     * Build Category → Subcategory → Child from CSV names.
     *
     * @param  array<string, string>  $data
     * @return list<int>
     */
    public static function resolveCategoryChainIds(array $data, bool $createMissing = true): array
    {
        $categoryName = trim((string) ($data['category'] ?? ''));
        $subName = trim((string) ($data['subcategory'] ?? ''));
        $childName = trim((string) ($data['child_category'] ?? ''));

        if ($categoryName === '' && ($subName !== '' || $childName !== '')) {
            throw new \InvalidArgumentException('subcategory/child_category need a category name.');
        }
        if ($subName === '' && $childName !== '') {
            throw new \InvalidArgumentException('child_category needs a subcategory name.');
        }

        $ids = [];
        $parent = null;

        if ($categoryName !== '') {
            $parent = static::resolveCategoryNode($categoryName, null, $createMissing);
            $ids[] = $parent->id;
        }

        if ($subName !== '' && $parent) {
            $parent = static::resolveCategoryNode($subName, $parent, $createMissing);
            $ids[] = $parent->id;
        }

        if ($childName !== '' && $parent) {
            $parent = static::resolveCategoryNode($childName, $parent, $createMissing);
            $ids[] = $parent->id;
        }

        return array_values(array_unique($ids));
    }

    public static function findBrand(string $name): ?Brand
    {
        $name = trim($name);

        return Brand::query()
            ->whereRaw('LOWER(name) = ?', [Str::lower($name)])
            ->first();
    }

    public static function resolveBrand(string $name, bool $createMissing = true): Brand
    {
        $existing = static::findBrand($name);
        if ($existing) {
            return $existing;
        }

        if (! $createMissing) {
            throw new \InvalidArgumentException(
                'Unknown brand "'.trim($name).'" — creation not confirmed; row skipped.'
            );
        }

        return static::findOrCreateBrand($name);
    }

    public static function findOrCreateBrand(string $name): Brand
    {
        $existing = static::findBrand($name);
        if ($existing) {
            return $existing;
        }

        $name = trim($name);
        $base = Str::slug($name) ?: 'brand';
        $slug = $base;
        $i = 2;
        while (Brand::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return Brand::create([
            'name' => $name,
            'slug' => $slug,
            'is_active' => true,
            'is_featured' => false,
        ]);
    }

    public static function findOrCreateTag(string $name): Tag
    {
        $name = trim($name);
        $slug = Str::slug($name);
        $existing = Tag::query()
            ->where(function ($query) use ($name, $slug) {
                $query->whereRaw('LOWER(name) = ?', [Str::lower($name)])
                    ->orWhere('slug', $slug);
            })
            ->first();
        if ($existing) {
            return $existing;
        }

        return Tag::create(['name' => $name]);
    }

    public static function findCategory(string $name, ?Category $parent): ?Category
    {
        $name = trim($name);
        $query = Category::query()->whereRaw('LOWER(name) = ?', [Str::lower($name)]);
        if ($parent) {
            $query->where('parent_id', $parent->id);
        } else {
            $query->whereNull('parent_id');
        }

        return $query->first();
    }

    public static function findOrCreateCategory(string $name, ?Category $parent): Category
    {
        $existing = static::findCategory($name, $parent);
        if ($existing) {
            return $existing;
        }

        $name = trim($name);
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 2;
        while (Category::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return Category::create([
            'name' => $name,
            'slug' => $slug,
            'parent_id' => $parent?->id,
            'is_active' => true,
            'show_in_menu' => true,
            'sort' => 0,
        ]);
    }

    protected static function resolveCategoryNode(string $name, ?Category $parent, bool $createMissing): Category
    {
        $existing = static::findCategory($name, $parent);
        if ($existing) {
            return $existing;
        }

        if (! $createMissing) {
            $label = $parent
                ? $parent->name.' › '.trim($name)
                : trim($name);

            throw new \InvalidArgumentException(
                'Unknown category "'.$label.'" — creation not confirmed; row skipped.'
            );
        }

        return static::findOrCreateCategory($name, $parent);
    }

    /**
     * @param  array<string, string>  $data
     * @return list<string>
     */
    protected static function missingCategoryPaths(array $data): array
    {
        if (! static::rowHasCategoryValues($data)) {
            return [];
        }

        $categoryName = trim((string) ($data['category'] ?? ''));
        $subName = trim((string) ($data['subcategory'] ?? ''));
        $childName = trim((string) ($data['child_category'] ?? ''));

        if ($categoryName === '' && ($subName !== '' || $childName !== '')) {
            return [];
        }
        if ($subName === '' && $childName !== '') {
            return [];
        }

        $missing = [];
        $parent = null;
        $path = [];
        $ancestorMissing = false;

        foreach (array_filter([$categoryName, $subName, $childName]) as $name) {
            $path[] = $name;
            if ($ancestorMissing) {
                $missing[] = implode(' › ', $path);

                continue;
            }

            $node = static::findCategory($name, $parent);
            if ($node === null) {
                $missing[] = implode(' › ', $path);
                $ancestorMissing = true;

                continue;
            }

            $parent = $node;
        }

        return $missing;
    }

    /**
     * @param  array<string, string>  $data
     */
    protected static function rowHasCategoryValues(array $data): bool
    {
        $hasCategoryColumns = array_key_exists('category', $data)
            || array_key_exists('subcategory', $data)
            || array_key_exists('child_category', $data);

        return $hasCategoryColumns && (
            ($data['category'] ?? '') !== ''
            || ($data['subcategory'] ?? '') !== ''
            || ($data['child_category'] ?? '') !== ''
        );
    }

    /**
     * @return \Generator<int, array<string, string>>
     */
    protected static function readRows(UploadedFile $file): \Generator
    {
        $realPath = $file->getRealPath();
        if ($realPath === false) {
            return;
        }

        $handle = fopen($realPath, 'r');
        if ($handle === false) {
            return;
        }

        try {
            $header = null;
            $rowNum = 0;

            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                if ($row === [null] || $row === false) {
                    continue;
                }
                if ($rowNum === 1 && isset($row[0])) {
                    $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $row[0]);
                }
                if ($header === null) {
                    $header = array_map(
                        fn ($h) => Str::of((string) $h)->lower()->replace([' ', '-'], '_')->toString(),
                        $row
                    );

                    continue;
                }
                if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                $data = [];
                foreach ($header as $i => $key) {
                    $data[$key] = array_key_exists($i, $row) ? trim((string) $row[$i]) : '';
                }

                yield $rowNum => $data;
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * Flatten a product into a TEMPLATE_HEADERS-ordered row for export.
     *
     * @return list<string|int|float|null>
     */
    public static function exportRow(Product $product): array
    {
        $chain = $product->relationLoaded('categories')
            ? $product->categoryChain()
            : $product->loadMissing('categories.parent.parent')->categoryChain();
        $yn = fn ($v) => $v ? 'Yes' : 'No';

        return [
            $product->sku,
            $product->name,
            $product->brand?->name,
            $chain->get(0)?->name,
            $chain->get(1)?->name,
            $chain->get(2)?->name,
            $product->price,
            $product->old_price,
            $product->price_segment_1,
            $product->price_segment_2,
            $product->price_segment_3,
            $yn($product->show_price),
            $yn($product->show_old_price),
            $yn($product->show_price_segment_1),
            $yn($product->show_price_segment_2),
            $yn($product->show_price_segment_3),
            $product->stock_qty,
            $product->unit,
            $yn($product->is_active),
            $yn($product->cart_enabled),
            $yn($product->is_featured),
            $yn($product->is_new_arrival),
            $yn($product->is_special_offer),
            $yn($product->is_stock_clearance),
            $product->mood,
            $product->tags->pluck('name')->implode(', '),
            implode(' | ', $product->specifications ?? []),
            $product->seo_title,
            $product->meta_keywords,
            $product->seo_description,
        ];
    }

    protected static function toBool(string $value): bool
    {
        return in_array(Str::lower($value), ['1', 'true', 'yes', 'y', 'on'], true);
    }

    protected static function toMood(string $value): string
    {
        $v = Str::lower(trim($value));
        foreach (Product::MOODS as $key => $label) {
            if ($v === $key || $v === Str::lower($label)) {
                return $key;
            }
        }

        return 'sell';
    }
}
