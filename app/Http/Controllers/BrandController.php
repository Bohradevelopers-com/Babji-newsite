<?php

namespace App\Http\Controllers;

use App\Models\Brand;

class BrandController extends Controller
{
    /** Public list of every active brand with its logo and product count. */
    public function index()
    {
        $brands = Brand::active()
            ->withCount(['products as products_count' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort')->orderBy('name')
            ->get();

        return view('brands.index', compact('brands'));
    }
}
