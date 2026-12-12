<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\JobOffer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->candidate(),
            'job_offer_id' => JobOffer::factory(),
            'cv_path' => 'application-cvs/cv.pdf',
            'cover_letter' => fake()->optional()->paragraph(),
            'status' => Application::STATUS_SENT,
        ];
    }
}
