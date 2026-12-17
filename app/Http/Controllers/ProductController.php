<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Support\SiteContent;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ProductController extends Controller
{
    /**
     * Catalogue listing. Filters (all optional, combinable):
     *   ?q=text            product name or SKU (each word matched)
     *   ?brand=slug        brand
     *   ?category=slug     category (includes descendants)
     */
    public function index(Request $request)
    {
        return $this->listing($request);
    }

    /** Products flagged New Arrival in the admin. */
    public function newArrivals(Request $request)
    {
        return $this->listing($request, fn ($q) => $q->where('is_new_arrival', true), 'New Stock Arrivals');
    }

    /** Products flagged Special Offer in the admin. */
    public function offers(Request $request)
    {
        return $this->listing($request, fn ($q) => $q->where('is_special_offer', true), 'Special Offers');
    }

    /** Products flagged Stock Clearance in the admin. */
    public function stockClearance(Request $request)
    {
        return $this->listing($request, fn ($q) => $q->where('is_stock_clearance', true), 'Stock Clearance');
    }

    public function show(string $slug)
    {
        $product = Product::active()->with(['brand', 'categories.parent', 'tags'])
            ->where('slug', $slug)
            ->firstOrFail();

        $product->increment('views');

        $related = Product::active()->with('brand')
            ->where('id', '!=', $product->id)
            ->when(
                $product->categories->isNotEmpty(),
                fn ($q) => $q->whereHas('categories', fn ($c) => $c->whereIn('categories.id', $product->categories->pluck('id'))),
                fn ($q) => $q->when($product->brand_id, fn ($b) => $b->where('brand_id', $product->brand_id))
            )
            ->orderByRaw('image is null')
            ->orderBy('name')
            ->take(8)
            ->get();

        $site = SiteContent::get();
        $message = 'Hello, I would like to enquire about: '.$product->display_name
            .' (SKU: '.$product->sku.")\n".url()->current();
        $whatsappUrl = SiteContent::whatsappUrl($message);
        $emailUrl = 'mailto:'.rawurlencode(SiteContent::enquireEmail())
            .'?subject='.rawurlencode('Product Enquiry: '.$product->display_name)
            .'&body='.rawurlencode($message);

        return view('products.show', compact('product', 'related', 'site', 'whatsappUrl', 'emailUrl'));
    }

    protected function listing(Request $request, ?callable $scope = null, ?string $forcedHeading = null)
    {
        $q = trim((string) $request->query('q', ''));
        $searchTerms = $this->searchTerms($q);

        $brandSlug = trim((string) $request->query('brand', ''));
        $categorySlug = trim((string) $request->query('category', ''));
        $brand = $brandSlug !== '' ? Brand::active()->where('slug', $brandSlug)->first() : null;
        $category = $categorySlug !== '' ? Category::active()->where('slug', $categorySlug)->first() : null;

        if ($brandSlug !== '' && ! $brand) {
            throw new NotFoundHttpException('Brand not found.');
        }
        if ($categorySlug !== '' && ! $category) {
            throw new NotFoundHttpException('Category not found.');
        }

        if ($category && (int) Category::storefrontProductCounts()->get($category->id, 0) < 1) {
            throw new NotFoundHttpException('Category not found.');
        }

        $products = Product::active()->with('brand')
            ->when($scope, $scope)
            ->when($searchTerms !== [], fn ($query) => $this->applySearch($query, $searchTerms))
            ->when($brand, fn ($query) => $query->where('brand_id', $brand->id))
            ->when($category, fn ($query) => $query->whereHas(
                'categories', fn ($c) => $c->whereIn('categories.id', $category->selfAndDescendantIds())
            ))
            ->orderByRaw('image is null')
            ->orderBy('name')
            ->paginate(24)
            ->withQueryString();

        $countBase = function ($query) use ($scope, $searchTerms) {
            if ($scope) {
                $scope($query);
            }
            if ($searchTerms !== []) {
                $this->applySearch($query, $searchTerms);
            }
        };

        $categoryCounts = Category::storefrontProductCounts(function ($query) use ($countBase, $brand) {
            $countBase($query);
            if ($brand) {
                $query->where('brand_id', $brand->id);
            }
        });

        $categories = Category::withoutEmptyMenuNodes(
            Category::menuTree(false, false)
                ->reject(fn (object $cat) => $this->isJunkCategoryName((string) $cat->name))
                ->values(),
            $categoryCounts
        );

        $brands = Brand::active()->orderBy('sort')->orderBy('name')
            ->withCount(['products as products_count' => function ($query) use ($countBase, $category) {
                $query->where('is_active', true);
                $countBase($query);
                if ($category) {
                    $query->whereHas(
                        'categories',
                        fn ($c) => $c->whereIn('categories.id', $category->selfAndDescendantIds())
                    );
                }
            }])
            ->get()
            ->filter(fn (Brand $brand) => (int) $brand->products_count > 0)
            ->values();

        $uncategorisedCount = Product::active()
            ->when($scope, $scope)
            ->when($searchTerms !== [], fn ($query) => $this->applySearch($query, $searchTerms))
            ->when($brand, fn ($query) => $query->where('brand_id', $brand->id))
            ->whereDoesntHave('categories')
            ->count();

        return view('products.index', compact(
            'products', 'q', 'brand', 'category', 'categories', 'categoryCounts', 'brands', 'forcedHeading', 'uncategorisedCount'
        ));
    }

    /**
     * @return list<string>
     */
    protected function searchTerms(string $q): array
    {
        if ($q === '') {
            return [];
        }

        return collect(preg_split('/\s+/', $q) ?: [])
            ->map(fn (string $term) => trim($term))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  list<string>  $terms
     */
    protected function applySearch($query, array $terms)
    {
        foreach ($terms as $term) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';
            $query->where(function ($where) use ($like) {
                $where->where('name', 'like', $like)->orWhere('sku', 'like', $like);
            });
        }

        return $query;
    }

    protected function isJunkCategoryName(string $name): bool
    {
        $normalized = strtoupper(trim($name));

        return in_array($normalized, ['ZZ S', 'ZZS', 'TEST'], true);
    }
}
