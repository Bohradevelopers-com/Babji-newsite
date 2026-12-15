<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Catalogue listing. Filters (all optional, combinable):
     *   ?q=text            product name or SKU
     *   ?brand=slug        brand (Brands table)
     *   ?category=slug     category, subcategory or child category (a category includes everything below it)
     */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q).'%';

        $brandSlug = trim((string) $request->query('brand', ''));
        $categorySlug = trim((string) $request->query('category', ''));
        $brand = $brandSlug !== '' ? Brand::active()->where('slug', $brandSlug)->first() : null;
        $category = $categorySlug !== '' ? Category::active()->where('slug', $categorySlug)->first() : null;
        // An unknown brand or category in the URL gives an empty result instead of silently showing everything.
        $unknownFilter = ($brandSlug !== '' && ! $brand) || ($categorySlug !== '' && ! $category);

        $products = Product::active()->with('brand')
            ->when($q !== '', fn ($query) => $query->where(
                fn ($where) => $where->where('name', 'like', $like)->orWhere('sku', 'like', $like)
            ))
            ->when($brand, fn ($query) => $query->where('brand_id', $brand->id))
            ->when($category, fn ($query) => $query->whereHas(
                'categories', fn ($c) => $c->whereIn('categories.id', $category->selfAndDescendantIds())
            ))
            ->when($unknownFilter, fn ($query) => $query->whereRaw('1 = 0'))
            ->orderByRaw('image is null')
            ->orderBy('name')
            ->paginate(24)
            ->withQueryString();

        $activeProduct = fn ($query) => $query->where('is_active', true);
        $categories = Category::menuTree(false);
        $categoryCounts = Category::query()->active()
            ->withCount(['products as products_count' => $activeProduct])
            ->pluck('products_count', 'id');
        $brands = Brand::active()->orderBy('sort')->orderBy('name')
            ->withCount(['products as products_count' => $activeProduct])
            ->get();

        return view('products.index', compact('products', 'q', 'brand', 'category', 'categories', 'categoryCounts', 'brands', 'unknownFilter'));
    }
}
