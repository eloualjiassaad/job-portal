<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->recruiter(),
            'name' => fake()->company(),
            'description' => fake()->optional()->paragraph(),
            'address' => fake()->optional()->address(),
            'website' => fake()->optional()->url(),
            'sector' => fake()->optional()->word(),
            'validation_status' => Company::STATUS_PENDING,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'validation_status' => Company::STATUS_APPROVED,
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'validation_status' => Company::STATUS_REJECTED,
        ]);
    }
}
