<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Support\ProductBulkEditor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductBulkEditTest extends TestCase
{
    use RefreshDatabase;

    protected function makeProduct(array $overrides = []): Product
    {
        return Product::query()->create(array_merge([
            'sku' => 'BULK-'.uniqid(),
            'name' => 'Bulk Product',
            'slug' => 'bulk-'.uniqid(),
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

    public function test_normalize_skips_empty_fields(): void
    {
        $this->assertSame([], ProductBulkEditor::normalize([
            'is_active' => null,
            'cart_enabled' => '',
            'mood' => '',
        ]));
    }

    public function test_normalize_accepts_yes_no_and_legacy_zero_one(): void
    {
        $this->assertSame(
            ['cart_enabled' => true, 'is_featured' => false],
            ProductBulkEditor::normalize([
                'cart_enabled' => 'yes',
                'is_featured' => 'no',
            ])
        );

        $this->assertSame(
            ['is_active' => true, 'cart_enabled' => false],
            ProductBulkEditor::normalize([
                'cart_enabled' => '0',
                'is_active' => '1',
            ])
        );
    }

    public function test_apply_disables_cart_on_selected_products(): void
    {
        $keep = $this->makeProduct(['sku' => 'KEEP-1', 'slug' => 'keep-1', 'cart_enabled' => true]);
        $a = $this->makeProduct(['sku' => 'OFF-1', 'slug' => 'off-1', 'cart_enabled' => true]);
        $b = $this->makeProduct(['sku' => 'OFF-2', 'slug' => 'off-2', 'cart_enabled' => true]);

        $applied = ProductBulkEditor::apply(collect([$a, $b]), [
            'cart_enabled' => 'no',
            'is_featured' => 'yes',
            'mood' => 'hot',
        ]);

        $this->assertSame([
            'cart_enabled' => false,
            'is_featured' => true,
            'mood' => 'hot',
        ], $applied);

        $this->assertFalse($a->fresh()->cart_enabled);
        $this->assertFalse($b->fresh()->cart_enabled);
        $this->assertTrue($a->fresh()->is_featured);
        $this->assertSame('hot', $a->fresh()->mood);
        $this->assertTrue($keep->fresh()->cart_enabled);
        $this->assertFalse($keep->fresh()->is_featured);
    }

    public function test_apply_sets_all_bulk_edit_boolean_fields(): void
    {
        $product = $this->makeProduct([
            'is_active' => true,
            'cart_enabled' => true,
            'is_featured' => true,
            'is_new_arrival' => true,
            'is_special_offer' => true,
            'is_stock_clearance' => true,
            'show_price' => true,
            'mood' => 'sell',
        ]);

        ProductBulkEditor::apply(collect([$product]), [
            'is_active' => 'no',
            'cart_enabled' => 'no',
            'is_featured' => 'no',
            'is_new_arrival' => 'no',
            'is_special_offer' => 'no',
            'is_stock_clearance' => 'no',
            'show_price' => 'no',
            'mood' => 'new',
        ]);

        $product->refresh();

        $this->assertFalse($product->is_active);
        $this->assertFalse($product->cart_enabled);
        $this->assertFalse($product->is_featured);
        $this->assertFalse($product->is_new_arrival);
        $this->assertFalse($product->is_special_offer);
        $this->assertFalse($product->is_stock_clearance);
        $this->assertFalse($product->show_price);
        $this->assertSame('new', $product->mood);
    }
}
