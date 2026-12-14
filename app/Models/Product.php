<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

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
    }

    public function brand() { return $this->belongsTo(Brand::class); }
    public function categories() { return $this->belongsToMany(Category::class); }
    public function tags() { return $this->belongsToMany(Tag::class); }

    /** Moods offered in the admin (value => label). */
    public const MOODS = ['sell' => 'Sell', 'new' => 'New', 'hot' => 'Hot'];

    /**
     * Category → subcategory → child category of the deepest category this product is in,
     * ordered top to bottom.
     *
     * @return \Illuminate\Support\Collection<int, Category>
     */
    public function categoryChain(): \Illuminate\Support\Collection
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
        return \Illuminate\Support\Str::ucfirst(\Illuminate\Support\Str::lower(trim(preg_replace('/\s+/', ' ', $this->name))));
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
     * segments 1, 2 or 3 use their segment price when that segment's toggle is on and it has a value,
     * otherwise the current price if its toggle is on, otherwise null ("Price on request").
     * null / 0 / anything else (the legacy "Default" segment) uses the current price.
     * Customer accounts do not exist yet; this is the hook for when they do.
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
     * All prices with their visibility, for the admin/exports.
     *
     * @return array<string, array{label: string, value: ?float, shown: bool}>
     */
    public function visiblePrices(): array
    {
        $out = [];
        foreach ([
            'current' => ['Current price', 'price', 'show_price'],
            'segment_1' => ['Segment 1 price', 'price_segment_1', 'show_price_segment_1'],
            'segment_2' => ['Segment 2 price', 'price_segment_2', 'show_price_segment_2'],
            'segment_3' => ['Segment 3 price', 'price_segment_3', 'show_price_segment_3'],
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
}



