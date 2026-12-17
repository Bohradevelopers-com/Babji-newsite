<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected static ?string $password;

    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Password1!'),
            'phone' => fake()->optional()->numerify('+971#########'),
            'company' => fake()->optional()->company(),
            'segment' => Customer::SEGMENT_B2C,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function wholesale(): static
    {
        return $this->state(fn () => ['segment' => Customer::SEGMENT_WHOLESALE]);
    }

    public function b2b(): static
    {
        return $this->state(fn () => ['segment' => Customer::SEGMENT_B2B]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
