<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Inquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_view_account(): void
    {
        $this->get(route('account.show'))->assertRedirect(route('login'));
    }

    public function test_customer_can_view_profile_and_update(): void
    {
        $customer = Customer::factory()->create([
            'name' => 'Old Name',
            'email' => 'old@example.com',
        ]);

        $this->actingAs($customer, 'customer')
            ->get(route('account.show'))
            ->assertOk()
            ->assertSee('Old Name')
            ->assertSee('Edit profile');

        $this->actingAs($customer, 'customer')
            ->put(route('account.update'), [
                'name' => 'New Name',
                'email' => 'new@example.com',
                'phone' => '+971500000000',
                'company' => 'Babji Buyer',
                'current_password' => 'Password1!',
            ])
            ->assertRedirect(route('account.show'));

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'name' => 'New Name',
            'email' => 'new@example.com',
            'company' => 'Babji Buyer',
        ]);
    }

    public function test_customer_sees_own_quote_enquiries(): void
    {
        $customer = Customer::factory()->create(['email' => 'buyer@example.com']);

        Inquiry::query()->create([
            'type' => 'quote',
            'customer_id' => $customer->id,
            'name' => 'Buyer',
            'email' => 'buyer@example.com',
            'message' => 'Need hinges',
            'status' => 'new',
        ]);

        Inquiry::query()->create([
            'type' => 'quote',
            'customer_id' => null,
            'name' => 'Other',
            'email' => 'other@example.com',
            'message' => 'Secret',
            'status' => 'new',
        ]);

        $this->actingAs($customer, 'customer')
            ->get(route('account.purchases'))
            ->assertOk()
            ->assertSee('Need hinges')
            ->assertDontSee('Secret');
    }
}
