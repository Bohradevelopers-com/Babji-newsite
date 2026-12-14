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
        'sale_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'weight' => 'decimal:3',
        'manage_stock' => 'boolean',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'gallery' => 'array',
    ];

    public function brand() { return $this->belongsTo(Brand::class); }
    public function categories() { return $this->belongsToMany(Category::class); }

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

    public function getHasSaleAttribute(): bool
    {
        return (float) $this->sale_price > 0 && (float) $this->sale_price < (float) $this->price;
    }

    /** The price a buyer pays now: the sale price when there is one. */
    public function getCurrentPriceAttribute(): float
    {
        return $this->has_sale ? (float) $this->sale_price : (float) $this->price;
    }

    public static function formatAed(float $amount): string
    {
        return 'AED '.number_format($amount, fmod($amount, 1.0) == 0.0 ? 0 : 2);
    }
}
