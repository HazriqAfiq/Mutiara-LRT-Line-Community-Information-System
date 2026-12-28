<?php

namespace Database\Factories;

use App\Models\Feedback;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Feedback>
 */
class FeedbackFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference_number' => fake()->unique()->numerify('FB-9###'),
            'user_id' => User::factory(),
            'feedback_type' => 'complaint',
            'title' => fake()->sentence(6),
            'category' => 'Construction Noise',
            'complaint_category' => 'Construction Noise',
            'location' => 'Jalan Penang, George Town',
            'description' => fake()->paragraph(),
            'status' => 'pending',
        ];
    }
}
