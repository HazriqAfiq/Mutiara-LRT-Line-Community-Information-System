<?php

namespace Database\Factories;

use App\Models\Feedback;
use App\Models\FeedbackResponse;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeedbackResponse>
 */
class FeedbackResponseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'feedback_id' => Feedback::factory(),
            'admin_id' => User::factory()->admin(),
            'message' => fake()->paragraph(),
            'action_taken' => null,
        ];
    }
}
