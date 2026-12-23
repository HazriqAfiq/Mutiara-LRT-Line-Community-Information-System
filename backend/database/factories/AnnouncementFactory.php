<?php

namespace Database\Factories;

use App\Models\Announcement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(6),
            'description' => fake()->paragraph(),
            'category' => 'General Update',
            'location' => 'Bayan Lepas, Penang',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'status' => 'published',
        ];
    }
}
