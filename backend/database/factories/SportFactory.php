<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Sport>
 */
class SportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Futsal', 'Badminton', 'Basket', 'Voli']),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
