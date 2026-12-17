<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Applies admin bulk-edit payloads to products. Empty / null fields are skipped.
 */
class ProductBulkEditor
{
    /** @var list<string> */
    public const BOOL_FIELDS = [
        'is_active',
        'cart_enabled',
        'is_featured',
        'is_new_arrival',
        'is_special_offer',
        'is_stock_clearance',
        'show_price',
    ];

    /**
     * @param  Collection<int, Product>|iterable<int, Product>  $products
     * @param  array<string, mixed>  $data
     * @return array<string, mixed> Fields that were applied
     */
    public static function apply(iterable $products, array $data): array
    {
        $updates = static::normalize($data);

        if ($updates === []) {
            return [];
        }

        $ids = Collection::wrap($products)->map(fn (Product $product) => $product->getKey())->all();

        if ($ids !== []) {
            Product::query()->whereIn('id', $ids)->update($updates);
        }

        return $updates;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalize(array $data): array
    {
        $updates = [];

        foreach (self::BOOL_FIELDS as $field) {
            if (! array_key_exists($field, $data) || $data[$field] === null || $data[$field] === '') {
                continue;
            }

            $updates[$field] = static::toBool($data[$field]);
        }

        if (array_key_exists('mood', $data) && $data['mood'] !== null && $data['mood'] !== '') {
            $updates['mood'] = (string) $data['mood'];
        }

        return $updates;
    }

    protected static function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $v = strtolower(trim((string) $value));

        return in_array($v, ['1', 'true', 'yes', 'y', 'on'], true);
    }
}
