<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHour(), function () {
            $urls = collect([
                ['loc' => route('home'), 'changefreq' => 'daily', 'priority' => '1.0'],
                ['loc' => route('products.index'), 'changefreq' => 'daily', 'priority' => '0.9'],
                ['loc' => route('brands'), 'changefreq' => 'weekly', 'priority' => '0.8'],
                ['loc' => route('new-arrivals'), 'changefreq' => 'daily', 'priority' => '0.7'],
                ['loc' => route('offers'), 'changefreq' => 'daily', 'priority' => '0.7'],
                ['loc' => route('stock-clearance'), 'changefreq' => 'daily', 'priority' => '0.7'],
                ['loc' => route('about'), 'changefreq' => 'monthly', 'priority' => '0.5'],
                ['loc' => route('contact'), 'changefreq' => 'monthly', 'priority' => '0.5'],
                ['loc' => route('quote'), 'changefreq' => 'monthly', 'priority' => '0.5'],
                ['loc' => route('catalogue'), 'changefreq' => 'monthly', 'priority' => '0.5'],
                ['loc' => route('trade-accounts'), 'changefreq' => 'monthly', 'priority' => '0.5'],
            ]);

            Product::query()->active()->orderBy('id')->select(['id', 'slug', 'updated_at'])
                ->chunkById(500, function ($products) use (&$urls) {
                    foreach ($products as $product) {
                        $urls->push([
                            'loc' => route('products.show', $product->slug),
                            'lastmod' => optional($product->updated_at)->toAtomString(),
                            'changefreq' => 'weekly',
                            'priority' => '0.6',
                        ]);
                    }
                });

            Brand::query()->active()->orderBy('id')->select(['slug', 'updated_at'])->get()
                ->each(function (Brand $brand) use ($urls) {
                    $urls->push([
                        'loc' => route('products.index', ['brand' => $brand->slug]),
                        'lastmod' => optional($brand->updated_at)->toAtomString(),
                        'changefreq' => 'weekly',
                        'priority' => '0.5',
                    ]);
                });

            $categoryCounts = Category::storefrontProductCounts();

            Category::query()->active()->orderBy('id')->select(['id', 'slug', 'updated_at'])->get()
                ->filter(fn (Category $category) => (int) $categoryCounts->get($category->id, 0) > 0)
                ->each(function (Category $category) use ($urls) {
                    $urls->push([
                        'loc' => route('products.index', ['category' => $category->slug]),
                        'lastmod' => optional($category->updated_at)->toAtomString(),
                        'changefreq' => 'weekly',
                        'priority' => '0.5',
                    ]);
                });

            Page::query()->active()->orderBy('id')->get(['slug', 'updated_at'])
                ->each(function (Page $page) use ($urls) {
                    $urls->push([
                        'loc' => $page->publicUrl(),
                        'lastmod' => optional($page->updated_at)->toAtomString(),
                        'changefreq' => 'monthly',
                        'priority' => '0.4',
                    ]);
                });

            return view('sitemap', ['urls' => $urls])->render();
        });

        return response($xml, 200)
            ->header('Content-Type', 'application/xml')
            ->header('Cache-Control', 'public, max-age=3600');
    }
}
