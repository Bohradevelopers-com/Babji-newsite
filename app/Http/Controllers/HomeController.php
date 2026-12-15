<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Product;
use App\Support\HomepageContent;

class HomeController extends Controller
{
    public function index()
    {
        $featured = Product::active()->with('brand')
            ->where('is_featured', true)
            ->orderByRaw('image is null')
            ->latest('id')
            ->take(8)
            ->get();

        if ($featured->count() < 8) {
            $featured = $featured->concat(
                Product::active()->withImage()->with('brand')
                    ->where('stock_status', 'in_stock')
                    ->whereNotIn('id', $featured->pluck('id'))
                    ->latest('id')
                    ->take(8 - $featured->count())
                    ->get()
            );
        }

        // No sales history yet, so "Best Seller" shows well-stocked products with photos.
        // Swap this for a real order-count ranking once orders live in the new site.
        $bestSellers = Product::active()->withImage()->with('brand')
            ->whereNotIn('id', $featured->pluck('id'))
            ->orderByDesc('stock_qty')
            ->orderBy('id')
            ->take(8)
            ->get();

        // The design shows two rows of five brand tiles: brands flagged Featured in the admin, by sort.
        $brands = Brand::active()->where('is_featured', true)->orderBy('sort')->orderBy('name')->take(10)->get();

        $testimonials = HomepageContent::get()['testimonials']['items'];

        return view('home', compact('featured', 'bestSellers', 'brands', 'testimonials'));
    }
}

