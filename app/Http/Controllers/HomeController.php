<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Product;
use App\Support\HomepageContent;

class HomeController extends Controller
{
    public function index()
    {
        $cardColumns = ['id', 'name', 'slug', 'sku', 'image', 'price', 'old_price', 'show_price', 'show_old_price', 'brand_id', 'stock_qty', 'stock_status', 'is_active', 'cart_enabled', 'price_segment_1', 'price_segment_2', 'price_segment_3', 'show_price_segment_1', 'show_price_segment_2', 'show_price_segment_3'];

        $featured = Product::active()->with('brand:id,name,slug')
            ->where('is_featured', true)
            ->orderByRaw('image is null')
            ->latest('id')
            ->take(8)
            ->get($cardColumns);

        if ($featured->count() < 8) {
            $featured = $featured->concat(
                Product::active()->withImage()->with('brand:id,name,slug')
                    ->where('stock_status', 'in_stock')
                    ->whereNotIn('id', $featured->pluck('id'))
                    ->latest('id')
                    ->take(8 - $featured->count())
                    ->get($cardColumns)
            );
        }

        // No sales history yet, so "Best Seller" shows well-stocked products with photos.
        // Swap this for a real order-count ranking once orders live in the new site.
        $bestSellers = Product::active()->withImage()->with('brand:id,name,slug')
            ->whereNotIn('id', $featured->pluck('id'))
            ->orderByDesc('stock_qty')
            ->orderBy('id')
            ->take(8)
            ->get($cardColumns);

        // The design shows two rows of five brand tiles: brands flagged Featured in the admin, by sort.
        $brands = Brand::active()->where('is_featured', true)->orderBy('sort')->orderBy('name')->take(10)->get(['id', 'name', 'slug', 'logo', 'sort']);

        $testimonials = HomepageContent::get()['testimonials']['items'];

        return view('home', compact('featured', 'bestSellers', 'brands', 'testimonials'));
    }
}
