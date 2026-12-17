<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmptyCategoryVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function makeProduct(array $overrides = []): Product
    {
        return Product::query()->create(array_merge([
            'sku' => 'CAT-'.uniqid(),
            'name' => 'Catalogue Product',
            'slug' => 'catalogue-'.uniqid(),
            'price' => 10,
            'show_price' => true,
            'is_active' => true,
            'cart_enabled' => true,
            'is_featured' => false,
            'is_new_arrival' => false,
            'is_special_offer' => false,
            'is_stock_clearance' => false,
            'mood' => 'sell',
            'stock_qty' => 5,
            'manage_stock' => false,
            'stock_status' => 'in_stock',
        ], $overrides));
    }

    public function test_empty_categories_are_hidden_from_listing_menu_and_sitemap(): void
    {
        $parent = Category::query()->create([
            'name' => 'Concealed Hinges',
            'slug' => 'concealed-hinges',
            'is_active' => true,
            'show_in_menu' => true,
            'sort' => 1,
        ]);
        $empty = Category::query()->create([
            'name' => 'Concealed Hinges Sub2',
            'slug' => 'concealed-hinges-sub2',
            'parent_id' => $parent->id,
            'is_active' => true,
            'show_in_menu' => true,
            'sort' => 1,
        ]);
        $stocked = Category::query()->create([
            'name' => 'Soft Close Hinges',
            'slug' => 'soft-close-hinges',
            'parent_id' => $parent->id,
            'is_active' => true,
            'show_in_menu' => true,
            'sort' => 2,
        ]);

        $product = $this->makeProduct(['name' => 'Clip Hinge', 'sku' => 'HINGE-1', 'slug' => 'clip-hinge']);
        $product->categories()->sync([$parent->id, $stocked->id]);
        Category::flushMenuCache();

        $listing = $this->get(route('products.index'));
        $listing->assertOk();
        $listing->assertSee('Soft Close Hinges', false);
        $listing->assertDontSee('Concealed Hinges Sub2', false);

        $this->get(route('products.index', ['category' => $empty->slug]))->assertNotFound();
        $this->get(route('products.index', ['category' => $stocked->slug]))->assertOk();

        $home = $this->get(route('home'));
        $home->assertOk();
        $home->assertDontSee('Concealed Hinges Sub2', false);

        $sitemap = $this->get(route('sitemap'));
        $sitemap->assertOk();
        $sitemap->assertDontSee($empty->slug);
        $sitemap->assertSee($stocked->slug);
    }

    public function test_menu_tree_omits_categories_without_products(): void
    {
        $emptyRoot = Category::query()->create([
            'name' => 'Empty Root',
            'slug' => 'empty-root',
            'is_active' => true,
            'show_in_menu' => true,
            'sort' => 1,
        ]);
        $parent = Category::query()->create([
            'name' => 'Stocked Root',
            'slug' => 'stocked-root',
            'is_active' => true,
            'show_in_menu' => true,
            'sort' => 2,
        ]);
        $emptyChild = Category::query()->create([
            'name' => 'Empty Child',
            'slug' => 'empty-child',
            'parent_id' => $parent->id,
            'is_active' => true,
            'show_in_menu' => true,
            'sort' => 1,
        ]);

        $product = $this->makeProduct();
        $product->categories()->sync([$parent->id]);
        Category::flushMenuCache();

        $tree = Category::menuTree();

        $this->assertFalse($tree->contains(fn (object $node) => $node->id === $emptyRoot->id));
        $this->assertTrue($tree->contains(fn (object $node) => $node->id === $parent->id));

        $stocked = $tree->firstWhere('id', $parent->id);
        $this->assertNotNull($stocked);
        $this->assertFalse($stocked->children->contains(fn (object $node) => $node->id === $emptyChild->id));
    }
}
