<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\JobCategory;
use App\Models\JobOffer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobOffer>
 */
class JobOfferFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory()->approved(),
            'category_id' => null,
            'title' => fake()->jobTitle(),
            'description' => fake()->paragraphs(2, true),
            'required_skills' => fake()->optional()->words(4, true),
            'contract_type' => fake()->randomElement(JobOffer::CONTRACT_TYPES),
            'salary' => fake()->optional()->randomElement([
                '35 000 € brut annuel',
                '2 500 € brut par mois',
                'À définir selon profil',
            ]),
            'location' => fake()->city(),
            'application_deadline' => now()->addDays(30)->toDateString(),
            'is_published' => true,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_published' => true,
        ]);
    }

    public function unpublished(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_published' => false,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'application_deadline' => now()->subDay()->toDateString(),
        ]);
    }

    public function withCategory(): static
    {
        return $this->state(fn (array $attributes) => [
            'category_id' => JobCategory::factory(),
        ]);
    }
}
