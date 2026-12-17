<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tag;
use App\Support\ProductCsv;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProductCsvImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_creates_product_brand_category_chain_and_tags(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'babji-csv-');
        $handle = fopen($path, 'w');
        fputcsv($handle, ProductCsv::TEMPLATE_HEADERS);
        fputcsv($handle, [
            'NEW-SKU-100',
            'Hydraulic Hinge',
            'Italiano',
            'Furniture Fittings',
            'Hinges',
            'Concealed Hinges',
            '12.50',
            '',
            '',
            '',
            '',
            'Yes',
            'No',
            'No',
            'No',
            'No',
            '25',
            'PKT',
            'Yes',
            'No',
            'No',
            'No',
            'No',
            'No',
            'sell',
            'hinge, soft close',
            'Steel | Clip-on',
            '',
            '',
            '',
        ]);
        fclose($handle);
        $file = new UploadedFile($path, 'products.csv', 'text/csv', null, true);

        $result = ProductCsv::import($file, createMissingBrandsAndCategories: true);

        $this->assertSame(1, $result['created']);
        $this->assertSame(0, $result['skipped']);
        $this->assertSame([], $result['errors']);

        $product = Product::where('sku', 'NEW-SKU-100')->first();
        $this->assertNotNull($product);
        $this->assertSame('Hydraulic Hinge', $product->name);

        $brand = Brand::where('name', 'Italiano')->first();
        $this->assertNotNull($brand);
        $this->assertSame($brand->id, $product->brand_id);

        $category = Category::whereNull('parent_id')->where('name', 'Furniture Fittings')->first();
        $sub = Category::where('parent_id', $category?->id)->where('name', 'Hinges')->first();
        $child = Category::where('parent_id', $sub?->id)->where('name', 'Concealed Hinges')->first();
        $this->assertNotNull($category);
        $this->assertNotNull($sub);
        $this->assertNotNull($child);
        $this->assertEqualsCanonicalizing(
            [$category->id, $sub->id, $child->id],
            $product->categories()->pluck('categories.id')->all()
        );

        $this->assertTrue(Tag::where('name', 'hinge')->exists());
        $this->assertTrue(Tag::where('name', 'soft close')->exists());
        $this->assertEqualsCanonicalizing(
            ['hinge', 'soft close'],
            $product->tags()->pluck('name')->all()
        );

        @unlink($path);
    }

    public function test_import_reuses_existing_brand_category_and_tag_names(): void
    {
        $brand = Brand::create(['name' => 'Sealo', 'slug' => 'sealo', 'is_active' => true]);
        $category = Category::create(['name' => 'Tools', 'slug' => 'tools', 'is_active' => true, 'show_in_menu' => true]);
        $tag = Tag::create(['name' => 'clearance']);

        $csv = implode("\n", [
            'sku,name,brand,category,tags',
            'EXIST-1,Disc Cutter,sealo,Tools,clearance',
        ]);
        $path = tempnam(sys_get_temp_dir(), 'babji-csv-');
        file_put_contents($path, $csv);
        $file = new UploadedFile($path, 'products.csv', 'text/csv', null, true);

        $result = ProductCsv::import($file, createMissingBrandsAndCategories: false);

        $this->assertSame(1, $result['created']);
        $this->assertSame(1, Brand::count());
        $this->assertSame(1, Category::whereNull('parent_id')->count());
        $this->assertSame(1, Tag::count());

        $product = Product::where('sku', 'EXIST-1')->first();
        $this->assertSame($brand->id, $product->brand_id);
        $this->assertTrue($product->categories->contains('id', $category->id));
        $this->assertTrue($product->tags->contains('id', $tag->id));

        @unlink($path);
    }

    public function test_import_skips_unknown_brand_and_category_unless_creation_confirmed(): void
    {
        $csv = implode("\n", [
            'sku,name,brand,category',
            'SKIP-1,Mystery Part,Brand New Co,Brand New Category',
        ]);
        $path = tempnam(sys_get_temp_dir(), 'babji-csv-');
        file_put_contents($path, $csv);
        $file = new UploadedFile($path, 'products.csv', 'text/csv', null, true);

        $preview = ProductCsv::previewMissingBrandsAndCategories($file);
        $this->assertSame(['Brand New Co'], $preview['new_brands']);
        $this->assertSame(['Brand New Category'], $preview['new_categories']);

        $result = ProductCsv::import($file, createMissingBrandsAndCategories: false);

        $this->assertSame(0, $result['created']);
        $this->assertSame(1, $result['skipped']);
        $this->assertSame(0, Brand::count());
        $this->assertSame(0, Category::count());
        $this->assertNull(Product::where('sku', 'SKIP-1')->first());
        $this->assertNotEmpty($result['errors']);

        @unlink($path);
    }

    public function test_import_creates_missing_brand_and_category_when_confirmed(): void
    {
        $csv = implode("\n", [
            'sku,name,brand,category',
            'MAKE-1,Approved Part,Fresh Brand,Fresh Category',
        ]);
        $path = tempnam(sys_get_temp_dir(), 'babji-csv-');
        file_put_contents($path, $csv);
        $file = new UploadedFile($path, 'products.csv', 'text/csv', null, true);

        $result = ProductCsv::import($file, createMissingBrandsAndCategories: true);

        $this->assertSame(1, $result['created']);
        $this->assertSame(0, $result['skipped']);
        $this->assertTrue(Brand::where('name', 'Fresh Brand')->exists());
        $this->assertTrue(Category::where('name', 'Fresh Category')->whereNull('parent_id')->exists());
        $this->assertNotNull(Product::where('sku', 'MAKE-1')->first());

        @unlink($path);
    }
}
