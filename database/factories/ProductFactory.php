<?php

namespace Database\Factories;

use App\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        return ['merchant_id' => Merchant::factory(), 'name' => fake()->words(2, true), 'category' => 'Minuman', 'price' => 15000, 'cost' => 5000, 'active' => true, 'available' => true, 'track_stock' => false];
    }
}
