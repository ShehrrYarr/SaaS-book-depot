<?php

namespace Database\Factories;

use App\Enums\ShopStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Shop>
 */
class ShopFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company().' Book Depot';

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'phone' => '0300'.fake()->numerify('#######'),
            'city' => fake()->randomElement(['Lahore', 'Karachi', 'Islamabad', 'Rawalpindi', 'Faisalabad', 'Multan']),
            'status' => ShopStatus::Active,
            'plan_name' => 'Standard',
            'expires_at' => now()->addYear()->toDateString(),
        ];
    }

    public function trial(): static
    {
        return $this->state(fn () => ['status' => ShopStatus::Trial, 'plan_name' => 'Trial', 'expires_at' => now()->addDays(14)->toDateString()]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['status' => ShopStatus::Suspended, 'suspended_at' => now(), 'suspension_reason' => 'Payment overdue']);
    }

    public function expired(): static
    {
        return $this->state(fn () => ['expires_at' => now()->subDay()->toDateString()]);
    }
}
