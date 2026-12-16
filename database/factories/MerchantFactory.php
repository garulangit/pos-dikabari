<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class MerchantFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->company(), 'trial_ends_at' => now()->addDays(14), 'prevent_negative' => true];
    }
}
