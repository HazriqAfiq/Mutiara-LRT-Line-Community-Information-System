<?php

namespace Tests\Feature;

use Database\Seeders\ProjectInformationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectInformationSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_twice_fills_the_public_pages_once(): void
    {
        $this->seed(ProjectInformationSeeder::class);
        $this->seed(ProjectInformationSeeder::class);

        $this->getJson('/api/announcements')->assertOk()->assertJsonCount(4, 'data');
        $this->getJson('/api/road-closures')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/stations')
            ->assertOk()
            ->assertJsonCount(16, 'data')
            ->assertJsonPath('data.0.code', 'ST01')
            ->assertJsonPath('data.0.latitude', 5.275);
        $this->getJson('/api/construction-zones')->assertOk()->assertJsonCount(4, 'data');
        $this->getJson('/api/map/route')
            ->assertOk()
            ->assertJsonCount(16, 'data')
            ->assertJsonPath('data.0', [5.275, 100.278]);
    }
}
