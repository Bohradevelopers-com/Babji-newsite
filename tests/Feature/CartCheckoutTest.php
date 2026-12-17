<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PaymentBank;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Support\Cart;
use App\Support\SiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function enableSiteCart(array $extra = []): void
    {
        SiteSetting::query()->updateOrCreate(
            ['key' => SiteContent::KEY],
            ['value' => array_replace(SiteContent::defaults(), [
                'cart_enabled' => true,
                'cod_enabled' => true,
                'bank_transfer_enabled' => true,
            ], $extra)]
        );
        SiteContent::flush();
    }

    protected function makePurchasableProduct(array $overrides = []): Product
    {
        return Product::query()->create(array_merge([
            'sku' => 'CART-SKU-1',
            'name' => 'Cartable Hinge',
            'slug' => 'cartable-hinge',
            'price' => 25.50,
            'show_price' => true,
            'is_active' => true,
            'cart_enabled' => true,
            'stock_qty' => 50,
            'manage_stock' => false,
            'stock_status' => 'in_stock',
        ], $overrides));
    }

    public function test_cart_redirects_to_quote_when_site_cart_disabled(): void
    {
        $this->get(route('cart'))->assertRedirect(route('quote'));
    }

    public function test_header_hides_cart_when_site_cart_disabled(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringNotContainsString('fa-cart-shopping', $html);
        $this->assertStringNotContainsString('aria-label="Cart', $html);
    }

    public function test_header_shows_cart_when_site_cart_enabled(): void
    {
        $this->enableSiteCart();

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('fa-cart-shopping', $html);
        $this->assertStringContainsString('aria-label="Cart', $html);
    }

    public function test_product_page_shows_quote_when_product_cart_disabled(): void
    {
        $this->enableSiteCart();
        $product = $this->makePurchasableProduct(['cart_enabled' => false]);

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('Request a Quote')
            ->assertDontSee('Add to Cart');
    }

    public function test_can_add_purchasable_product_to_cart_and_checkout_with_cod(): void
    {
        $this->enableSiteCart();
        $product = $this->makePurchasableProduct();

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('Add to Cart')
            ->assertSee('Request a Quote');

        $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'qty' => 2,
        ])->assertRedirect(route('cart'));

        $this->assertSame(2, Cart::count());

        $this->post(route('checkout.store'), [
            'name' => 'Trade Buyer',
            'email' => 'buyer@example.com',
            'phone' => '+971500000001',
            'company' => 'Workshop LLC',
            'address_line1' => '18th Street',
            'city' => 'Dubai',
            'emirate' => 'Dubai',
            'country' => 'United Arab Emirates',
            'payment_method' => Order::PAYMENT_COD,
            'notes' => 'Call on arrival',
        ])->assertRedirect();

        $order = Order::query()->first();
        $this->assertNotNull($order);
        $this->assertSame(Order::PAYMENT_COD, $order->payment_method);
        $this->assertSame(Order::PAYMENT_PENDING, $order->payment_status);
        $this->assertSame('51.00', (string) $order->total);
        $this->assertCount(1, $order->items);
        $this->assertSame(2, $order->items->first()->qty);
        $this->assertTrue(Cart::isEmpty());
    }

    public function test_bank_transfer_checkout_stores_bank_snapshot(): void
    {
        $this->enableSiteCart();
        $product = $this->makePurchasableProduct(['sku' => 'CART-SKU-2', 'slug' => 'cartable-hinge-2']);
        $bank = PaymentBank::query()->create([
            'name' => 'Main AED',
            'bank_name' => 'Emirates NBD',
            'account_name' => 'Babji Trading LLC',
            'account_number' => '1234567890',
            'iban' => 'AE070331234567890123456',
            'is_active' => true,
            'sort' => 1,
        ]);

        $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'qty' => 1,
        ])->assertRedirect(route('cart'));

        $response = $this->post(route('checkout.store'), [
            'name' => 'Bank Buyer',
            'email' => 'bank@example.com',
            'phone' => '+971500000002',
            'address_line1' => 'Ras Al Khor',
            'city' => 'Dubai',
            'emirate' => 'Dubai',
            'country' => 'United Arab Emirates',
            'payment_method' => Order::PAYMENT_BANK_TRANSFER,
            'payment_bank_id' => $bank->id,
        ]);

        $order = Order::query()->first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('checkout.success', $order));
        $this->assertSame(Order::PAYMENT_BANK_TRANSFER, $order->payment_method);
        $this->assertSame(Order::PAYMENT_AWAITING_TRANSFER, $order->payment_status);
        $this->assertSame('Main AED', $order->payment_bank['name'] ?? null);
        $this->assertSame('Emirates NBD', $order->payment_bank['bank_name'] ?? null);
    }

    public function test_cannot_add_product_when_no_storefront_price(): void
    {
        $this->enableSiteCart();
        $product = $this->makePurchasableProduct([
            'show_price' => false,
            'price' => 0,
        ]);

        $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'qty' => 1,
        ])->assertSessionHasErrors('cart');

        $this->assertTrue(Cart::isEmpty());
    }
}
