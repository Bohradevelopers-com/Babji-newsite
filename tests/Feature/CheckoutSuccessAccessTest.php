<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Support\SiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutSuccessAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function enableSiteCart(): void
    {
        SiteSetting::query()->updateOrCreate(
            ['key' => SiteContent::KEY],
            ['value' => array_replace(SiteContent::defaults(), [
                'cart_enabled' => true,
                'cod_enabled' => true,
                'bank_transfer_enabled' => false,
            ])]
        );
        SiteContent::flush();
    }

    public function test_guest_cannot_open_order_success_without_checkout_session(): void
    {
        $this->enableSiteCart();

        $order = Order::query()->create([
            'number' => 'BJ-TEST-LOCKED',
            'customer_id' => null,
            'name' => 'Guest',
            'email' => 'guest@example.com',
            'phone' => '+971500000099',
            'address_line1' => 'Street',
            'city' => 'Dubai',
            'emirate' => 'Dubai',
            'country' => 'United Arab Emirates',
            'status' => Order::STATUS_PENDING,
            'payment_method' => Order::PAYMENT_COD,
            'payment_status' => Order::PAYMENT_PENDING,
            'subtotal' => 10,
            'total' => 10,
            'currency' => 'AED',
        ]);

        $this->get(route('checkout.success', $order))
            ->assertRedirect(route('home'));
    }

    public function test_checkout_sets_session_and_allows_success_page(): void
    {
        $this->enableSiteCart();

        $product = Product::query()->create([
            'sku' => 'LOCK-SKU-1',
            'name' => 'Lockable Product',
            'slug' => 'lockable-product',
            'price' => 12,
            'show_price' => true,
            'is_active' => true,
            'cart_enabled' => true,
            'stock_qty' => 10,
            'manage_stock' => false,
            'stock_status' => 'in_stock',
        ]);

        $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'qty' => 1,
        ])->assertRedirect(route('cart'));

        $response = $this->post(route('checkout.store'), [
            'name' => 'Buyer',
            'email' => 'buyer@example.com',
            'phone' => '+971500000088',
            'address_line1' => 'Bay 18',
            'city' => 'Dubai',
            'emirate' => 'Dubai',
            'country' => 'United Arab Emirates',
            'payment_method' => Order::PAYMENT_COD,
        ]);

        $order = Order::query()->first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('checkout.success', $order));
        $response->assertSessionHas('checkout.placed_order_id', $order->id);

        $this->get(route('checkout.success', $order))
            ->assertOk()
            ->assertSee($order->number);
    }
}
