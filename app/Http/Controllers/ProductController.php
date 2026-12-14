<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q).'%';

        $products = Product::active()->with('brand')
            ->when($q !== '', fn ($query) => $query->where(
                fn ($where) => $where->where('name', 'like', $like)->orWhere('sku', 'like', $like)
            ))
            ->orderByRaw('image is null')
            ->orderBy('name')
            ->paginate(24)
            ->withQueryString();

        return view('products.index', compact('products', 'q'));
    }
}
