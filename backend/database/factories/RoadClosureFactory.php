<?php

namespace Database\Factories;

use App\Models\RoadClosure;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoadClosure>
 */
class RoadClosureFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'road_name' => 'Jalan Masjid Negeri',
            'location' => 'George Town, Penang',
            'latitude' => 5.402,
            'longitude' => 100.303,
            'description' => fake()->paragraph(),
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'alternative_route' => 'Use Jalan Scotland.',
            'pedestrian_access' => 'The walkway stays open.',
            'status' => 'scheduled',
        ];
    }
}
