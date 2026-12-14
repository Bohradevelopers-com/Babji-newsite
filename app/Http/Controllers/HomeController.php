<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Product;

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

        $brands = Brand::orderBy('sort')->orderBy('name')->get();

        // PLACEHOLDER testimonials: replace with real customer quotes before launch.
        $testimonials = [
            ['quote' => 'Babji keep the fittings we use every week in stock, and a quote request usually comes back the same day with clear trade pricing.', 'name' => 'Ahmed R.', 'role' => 'Joinery workshop, Sharjah'],
            ['quote' => 'We source hinges, runners and handles for our fit-out jobs here. The team knows the products and helps us find the right SKU fast.', 'name' => 'Priya N.', 'role' => 'Fit-out contractor, Dubai'],
            ['quote' => 'Reliable supply of holesaws and cutting discs for our sites. Bulk orders are packed well and ready for collection on time.', 'name' => 'Omar K.', 'role' => 'Site engineer, Abu Dhabi'],
        ];

        return view('home', compact('featured', 'bestSellers', 'brands', 'testimonials'));
    }
}
