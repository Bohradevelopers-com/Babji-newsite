<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_and_login(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Aisha Khan',
            'email' => 'aisha@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('verification.notice'));

        $this->assertAuthenticatedAs(
            Customer::where('email', 'aisha@example.com')->first(),
            'customer'
        );

        $this->assertSame(Customer::SEGMENT_B2C, Customer::where('email', 'aisha@example.com')->value('segment'));

        auth('customer')->logout();

        $this->post(route('login.store'), [
            'email' => 'aisha@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('account.show'));

        $this->assertAuthenticated('customer');
    }

    public function test_inactive_customer_cannot_login(): void
    {
        $customer = Customer::factory()->inactive()->create([
            'email' => 'off@example.com',
            'password' => 'password123',
        ]);

        $this->post(route('login.store'), [
            'email' => $customer->email,
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest('customer');
    }

    public function test_staff_user_cannot_use_customer_login(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'password123',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->post(route('login.store'), [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest('customer');
    }

    public function test_storefront_shows_segment_price_for_logged_in_customer(): void
    {
        $product = Product::query()->create([
            'sku' => 'SEG-1',
            'name' => 'Segment Tool',
            'slug' => 'segment-tool',
            'price' => 100,
            'show_price' => true,
            'old_price' => 120,
            'show_old_price' => true,
            'price_segment_1' => 70,
            'show_price_segment_1' => true,
            'price_segment_2' => 80,
            'show_price_segment_2' => true,
            'price_segment_3' => 90,
            'show_price_segment_3' => true,
            'is_active' => true,
            'stock_qty' => 5,
        ]);

        $guest = $product->storefrontDisplay(null);
        $this->assertTrue($guest['show']);
        $this->assertSame(100.0, $guest['price']);
        $this->assertTrue($guest['has_sale']);

        $wholesale = Customer::factory()->wholesale()->create();
        $display = $product->storefrontDisplay($wholesale);
        // Wholesale maps to price_segment_3 (best trade price in catalogue data).
        $this->assertSame(90.0, $display['price']);
        $this->assertFalse($display['has_sale']);

        $b2c = Customer::factory()->create(['segment' => Customer::SEGMENT_B2C]);
        $this->assertSame(70.0, $product->storefrontDisplay($b2c)['price']);
    }
}
