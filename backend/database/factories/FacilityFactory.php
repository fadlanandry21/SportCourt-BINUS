<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Facility>
 */
class FacilityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'University Sports Hall',
            'location' => 'BINUS University Campus',
            'description' => 'Fasilitas lapangan olahraga indoor serbaguna.',
            'is_active' => true,
        ];
    }
}
