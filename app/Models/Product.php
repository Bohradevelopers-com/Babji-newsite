<?php

namespace App\Models;

use App\Concerns\DeletesReplacedMedia;
use App\Support\SiteContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Product extends Model
{
    use DeletesReplacedMedia;
    use SoftDeletes;

    /** @var list<string> */
    protected array $mediaColumns = ['image'];

    /** @var list<string> */
    protected array $mediaArrayColumns = ['gallery'];

    protected $guarded = [];

    protected $casts = [
        'price' => 'decimal:2',
        'old_price' => 'decimal:2',
        'price_segment_1' => 'decimal:2',
        'price_segment_2' => 'decimal:2',
        'price_segment_3' => 'decimal:2',
        'show_price' => 'boolean',
        'show_price_segment_1' => 'boolean',
        'show_price_segment_2' => 'boolean',
        'show_price_segment_3' => 'boolean',
        'show_old_price' => 'boolean',
        'specifications' => 'array',
        'is_new_arrival' => 'boolean',
        'is_special_offer' => 'boolean',
        'is_stock_clearance' => 'boolean',
        'views' => 'integer',
        'cost_price' => 'decimal:2',
        'weight' => 'decimal:3',
        'manage_stock' => 'boolean',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'cart_enabled' => 'boolean',
        'gallery' => 'array',
    ];

    protected static function booted(): void
    {
        // Keep the stock status in step with the quantity entered in the admin.
        static::saving(function (Product $product) {
            if ($product->isDirty('stock_qty') && $product->stock_status !== 'on_backorder') {
                $product->stock_status = (int) $product->stock_qty > 0 ? 'in_stock' : 'out_of_stock';
            }
        });

        static::saved(function (Product $product) {
            if ($product->wasRecentlyCreated || $product->wasChanged('is_active')) {
                Category::flushMenuCache();
            }
        });
        static::deleted(fn () => Category::flushMenuCache());
        static::restored(fn () => Category::flushMenuCache());
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class);
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class);
    }

    /** Moods offered in the admin (value => label). */
    public const MOODS = ['sell' => 'Sell', 'new' => 'New', 'hot' => 'Hot'];

    /**
     * Category → subcategory → child category of the deepest category this product is in,
     * ordered top to bottom.
     *
     * @return Collection<int, Category>
     */
    public function categoryChain(): Collection
    {
        $node = $this->categories->sortByDesc('level')->first();
        $chain = collect();
        while ($node && $chain->count() < 3) {
            $chain->prepend($node);
            $node = $node->parent;
        }

        return $chain;
    }

    /** "Category › Subcategory › Child" for lists and exports. */
    public function getCategoryPathAttribute(): ?string
    {
        $chain = $this->categoryChain();

        return $chain->isEmpty() ? null : $chain->pluck('name')->implode(' › ');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeWithImage(Builder $query): Builder
    {
        return $query->whereNotNull('image');
    }

    /** Public URL of the main photo, or null when the product has none. */
    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset('storage/'.$this->image) : null;
    }

    /** Sentence-case name for the storefront (legacy names are stored in capitals). */
    public function getDisplayNameAttribute(): string
    {
        return Str::ucfirst(Str::lower(trim(preg_replace('/\s+/', ' ', $this->name))));
    }

    /** True when the current price is switched on and has a value (public price on the storefront). */
    public function getShowsPriceAttribute(): bool
    {
        return (bool) $this->show_price && (float) $this->price > 0;
    }

    /** True when the old price is shown struck through next to the current price. */
    public function getHasSaleAttribute(): bool
    {
        return $this->shows_price && (bool) $this->show_old_price
            && (float) $this->old_price > 0 && (float) $this->old_price > (float) $this->price;
    }

    /** The price a buyer pays now (the "current price" in the admin). */
    public function getCurrentPriceAttribute(): float
    {
        return (float) $this->price;
    }

    /**
     * Price for a customer segment, respecting the per-price toggles:
     * 1 = B2C, 2 = B2B, 3 = Wholesale (best/lowest trade price in imported data).
     * Uses segment price when that toggle is on and valued; otherwise falls back
     * to guest/current price when shown, else null ("Price on request").
     */
    public function priceFor(?int $segment): ?float
    {
        [$column, $toggle] = match ($segment) {
            1 => ['price_segment_1', 'show_price_segment_1'],
            2 => ['price_segment_2', 'show_price_segment_2'],
            3 => ['price_segment_3', 'show_price_segment_3'],
            default => [null, null],
        };

        if ($column && $this->{$toggle} && (float) $this->{$column} > 0) {
            return (float) $this->{$column};
        }

        return $this->shows_price ? (float) $this->price : null;
    }

    /**
     * Storefront price block for the current (or given) customer.
     * Guests / no segment → public price + old_price. Logged-in segments → their segment price.
     *
     * @return array{show: bool, price: ?float, old_price: ?float, has_sale: bool}
     */
    public function storefrontDisplay(?Customer $customer = null): array
    {
        $customer ??= auth('customer')->user();
        $segment = $customer?->segmentNumber();

        if ($segment !== null) {
            $price = $this->priceFor($segment);

            return [
                'show' => $price !== null,
                'price' => $price,
                'old_price' => null,
                'has_sale' => false,
            ];
        }

        return [
            'show' => $this->shows_price,
            'price' => $this->shows_price ? $this->current_price : null,
            'old_price' => $this->has_sale ? (float) $this->old_price : null,
            'has_sale' => $this->has_sale,
        ];
    }

    /**
     * All prices with their visibility, for the admin/exports.
     *
     * @return array<string, array{label: string, value: ?float, shown: bool}>
     */
    public function visiblePrices(): array
    {
        $out = [];
        foreach ([
            'current' => ['Guest price', 'price', 'show_price'],
            'segment_1' => ['B2C price', 'price_segment_1', 'show_price_segment_1'],
            'segment_2' => ['B2B price', 'price_segment_2', 'show_price_segment_2'],
            'segment_3' => ['Wholesale price', 'price_segment_3', 'show_price_segment_3'],
            'old' => ['Previous price', 'old_price', 'show_old_price'],
        ] as $key => [$label, $column, $toggle]) {
            $out[$key] = [
                'label' => $label,
                'value' => $this->{$column} !== null ? (float) $this->{$column} : null,
                'shown' => (bool) $this->{$toggle},
            ];
        }

        return $out;
    }

    public static function formatAed(float $amount): string
    {
        return 'AED '.number_format($amount, fmod($amount, 1.0) == 0.0 ? 0 : 2);
    }

    /**
     * True when site cart is on, this product allows cart, and a storefront price is shown.
     */
    public function isPurchasable(?Customer $customer = null): bool
    {
        if (! SiteContent::cartEnabled()) {
            return false;
        }

        if (! $this->cart_enabled || ! $this->is_active) {
            return false;
        }

        return (bool) ($this->storefrontDisplay($customer)['show'] ?? false);
    }

    /** Max qty allowed in cart when stock is managed; null means no hard cap from stock. */
    public function maxCartQty(): ?int
    {
        if (! $this->manage_stock) {
            return null;
        }

        return max(0, (int) $this->stock_qty);
    }
}
