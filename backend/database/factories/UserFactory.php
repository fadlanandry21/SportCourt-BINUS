<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Enums\UserType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'sso_subject' => null,
            'university_id' => (string) fake()->unique()->numberBetween(2500000000, 2999999999),
            'name' => fake()->name(),
            'email' => fake()->unique()->userName() . '@binus.ac.id',
            'user_type' => UserType::STUDENT,
            'role' => UserRole::USER,
            'is_active' => true,
            'last_login_at' => now(),
            'email_verified_at' => now(),
            'password' => 'password123',
            'remember_token' => Str::random(10),
        ];
    }

    public function facilitator(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::FACILITATOR,
            'user_type' => UserType::STAFF,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::ADMIN,
            'user_type' => UserType::STAFF,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => [
            'is_active' => false,
        ]);
    }
}
