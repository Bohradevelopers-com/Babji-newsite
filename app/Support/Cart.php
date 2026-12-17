<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;

/**
 * Session-backed storefront cart. Keys are product ids; values are quantities.
 */
class Cart
{
    public const SESSION_KEY = 'storefront_cart';

    /** @return array<int, int> product_id => qty */
    public static function raw(): array
    {
        $items = Session::get(static::SESSION_KEY, []);

        if (! is_array($items)) {
            return [];
        }

        $clean = [];
        foreach ($items as $productId => $qty) {
            $id = (int) $productId;
            $quantity = (int) $qty;
            if ($id > 0 && $quantity > 0) {
                $clean[$id] = $quantity;
            }
        }

        return $clean;
    }

    public static function count(): int
    {
        return array_sum(static::raw());
    }

    public static function isEmpty(): bool
    {
        return static::count() === 0;
    }

    public static function clear(): void
    {
        Session::forget(static::SESSION_KEY);
    }

    public static function add(Product $product, int $qty = 1): void
    {
        if (! $product->isPurchasable()) {
            abort(422, 'This product cannot be added to the cart.');
        }

        $qty = max(1, $qty);
        $items = static::raw();
        $next = ($items[$product->id] ?? 0) + $qty;
        $items[$product->id] = static::clampQty($product, $next);
        Session::put(static::SESSION_KEY, $items);
    }

    public static function update(Product $product, int $qty): void
    {
        $items = static::raw();

        // Do not re-add products that are no longer in the cart.
        if (! array_key_exists($product->id, $items)) {
            return;
        }

        if ($qty <= 0) {
            unset($items[$product->id]);
            Session::put(static::SESSION_KEY, $items);

            return;
        }

        if (! $product->isPurchasable()) {
            unset($items[$product->id]);
            Session::put(static::SESSION_KEY, $items);

            return;
        }

        $items[$product->id] = static::clampQty($product, $qty);
        Session::put(static::SESSION_KEY, $items);
    }

    public static function remove(Product $product): void
    {
        $items = static::raw();
        unset($items[$product->id]);
        Session::put(static::SESSION_KEY, $items);
    }

    /**
     * @return Collection<int, array{product: Product, qty: int, unit_price: float, line_total: float}>
     */
    public static function lines(): Collection
    {
        $raw = static::raw();
        if ($raw === []) {
            return collect();
        }

        $products = Product::query()
            ->whereIn('id', array_keys($raw))
            ->get()
            ->keyBy('id');

        $lines = collect();
        $changed = false;
        $nextRaw = [];

        foreach ($raw as $productId => $qty) {
            $product = $products->get($productId);
            if (! $product || ! $product->isPurchasable()) {
                $changed = true;

                continue;
            }

            $qty = static::clampQty($product, $qty);
            if ($qty <= 0) {
                $changed = true;

                continue;
            }

            $pricing = $product->storefrontDisplay();
            $unit = (float) ($pricing['price'] ?? 0);
            $nextRaw[$productId] = $qty;
            $lines->push([
                'product' => $product,
                'qty' => $qty,
                'unit_price' => $unit,
                'line_total' => round($unit * $qty, 2),
            ]);
        }

        if ($changed || $nextRaw !== $raw) {
            Session::put(static::SESSION_KEY, $nextRaw);
        }

        return $lines;
    }

    public static function subtotal(): float
    {
        return round((float) static::lines()->sum('line_total'), 2);
    }

    protected static function clampQty(Product $product, int $qty): int
    {
        $qty = max(0, $qty);
        $max = $product->maxCartQty();
        if ($max !== null) {
            $qty = min($qty, $max);
        }

        return $qty;
    }
}
