<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Support\Cart;
use App\Support\SiteContent;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class QaSecurityFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_login_is_rate_limited(): void
    {
        Customer::factory()->create([
            'email' => 'locked@example.test',
            'password' => 'Password1!',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->from(route('login'))->post(route('login.store'), [
                'email' => 'locked@example.test',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->from(route('login'))->post(route('login.store'), [
            'email' => 'locked@example.test',
            'password' => 'wrong-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
    }

    public function test_password_reset_routes_exist(): void
    {
        $this->get(route('password.request'))->assertOk()->assertSee('Forgot password');
    }

    public function test_orders_and_enquiries_are_scoped_to_customer_id_not_email(): void
    {
        $owner = Customer::factory()->create(['email' => 'owner@example.test']);
        $intruder = Customer::factory()->create(['email' => 'owner@example.test.spoof']);

        Order::query()->create([
            'number' => 'ORD-TEST-1',
            'customer_id' => $owner->id,
            'name' => 'Owner',
            'email' => $owner->email,
            'phone' => '0500000000',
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

        // Guest enquiry that only matches by email — must not appear for a different account.
        Inquiry::query()->create([
            'type' => 'quote',
            'customer_id' => null,
            'name' => 'Guest',
            'email' => $intruder->email,
            'message' => 'Quote please',
            'status' => 'new',
        ]);

        $this->actingAs($intruder, 'customer')
            ->get(route('account.purchases'))
            ->assertOk()
            ->assertDontSee('ORD-TEST-1')
            ->assertDontSee('Quote please');
    }

    public function test_security_headers_are_present(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_debug_json_errors_do_not_expose_paths_when_debug_off(): void
    {
        config(['app.debug' => false]);

        $response = $this->getJson('/api/products');

        $response->assertNotFound();
        $this->assertStringNotContainsString('Babji-newsite', $response->getContent());
        $this->assertStringNotContainsString('vendor\\', $response->getContent());
    }

    public function test_cart_update_does_not_readd_removed_product(): void
    {
        SiteSetting::query()->updateOrCreate(
            ['key' => SiteContent::KEY],
            ['value' => array_replace(SiteContent::defaults(), ['cart_enabled' => true])]
        );
        SiteContent::flush();

        $product = Product::query()->create([
            'sku' => 'QA-CART-1',
            'name' => 'QA Cart Product',
            'slug' => 'qa-cart-product',
            'price' => 12,
            'show_price' => true,
            'is_active' => true,
            'cart_enabled' => true,
            'stock_qty' => 10,
            'manage_stock' => false,
            'stock_status' => 'in_stock',
        ]);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty' => 1])->assertRedirect(route('cart'));
        $this->delete(route('cart.destroy', $product))->assertRedirect(route('cart'));
        $this->assertTrue(Cart::isEmpty());

        $this->put(route('cart.update', $product), ['qty' => 2])
            ->assertRedirect(route('cart'))
            ->assertSessionHasErrors('cart');

        $this->assertTrue(Cart::isEmpty());
    }

    public function test_registration_sends_verification_email(): void
    {
        Notification::fake();

        $this->post(route('register.store'), [
            'name' => 'New Buyer',
            'email' => 'newbuyer@example.test',
            'password' => 'Password1!',
            'password_confirmation' => 'Password1!',
        ])->assertRedirect(route('verification.notice'));

        $customer = Customer::query()->where('email', 'newbuyer@example.test')->first();
        $this->assertNotNull($customer);
        $this->assertNull($customer->email_verified_at);

        Notification::assertSentTo($customer, VerifyEmail::class);
    }
}
