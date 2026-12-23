<?php

namespace Tests\Feature;

use App\Models\RoadClosure;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoadClosureTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $changes = []): array
    {
        return [
            'title' => 'Jalan Burma lane closure',
            'road_name' => 'Jalan Burma',
            'location' => 'George Town, Penang',
            'latitude' => 5.42,
            'longitude' => 100.32,
            'description' => 'One lane is closed for utility works.',
            'start_date' => '2026-12-26',
            'end_date' => '2026-12-31',
            'alternative_route' => 'Use Jalan Macalister.',
            'pedestrian_access' => 'The walkway stays open.',
            'status' => 'active',
            ...$changes,
        ];
    }

    public function test_visitors_see_active_closures_first(): void
    {
        foreach (['completed', 'scheduled', 'active'] as $status) {
            RoadClosure::factory()->create(['status' => $status]);
        }

        $response = $this->getJson('/api/road-closures')->assertOk();

        $this->assertSame(['active', 'scheduled', 'completed'], $response->json('data.*.status'));
        $this->assertSame(5.402, $response->json('data.0.latitude'));
        $this->getJson('/api/road-closures/'.$response->json('data.0.id'))
            ->assertOk()
            ->assertJsonPath('data.end_date', '2026-12-31');
        $this->getJson('/api/road-closures/999')->assertNotFound();
    }

    public function test_admin_can_create_edit_and_delete_a_closure(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $id = $this->postJson('/api/road-closures', $this->payload())->assertCreated()->json('data.id');

        // The form leaves out coordinates that were cleared.
        $changes = Arr::except($this->payload(['status' => 'completed', 'alternative_route' => '']), ['latitude', 'longitude']);
        $this->putJson("/api/road-closures/$id", $changes)
            ->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.alternative_route', null)
            ->assertJsonPath('data.latitude', null)
            ->assertJsonPath('data.longitude', null);

        $this->deleteJson("/api/road-closures/$id")->assertNoContent();
        $this->assertDatabaseCount('road_closures', 0);
    }

    public function test_only_admins_can_make_changes(): void
    {
        $closure = RoadClosure::factory()->create();
        $requests = [
            ['POST', '/api/road-closures'],
            ['PUT', "/api/road-closures/{$closure->id}"],
            ['DELETE', "/api/road-closures/{$closure->id}"],
        ];

        foreach ($requests as [$method, $url]) {
            $this->json($method, $url, $this->payload())->assertUnauthorized();
        }

        Sanctum::actingAs(User::factory()->create());
        foreach ($requests as [$method, $url]) {
            $this->json($method, $url, $this->payload())->assertForbidden();
        }

        $this->assertDatabaseCount('road_closures', 1);
    }

    public function test_invalid_closures_are_rejected(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        foreach ([
            'title' => '',
            'road_name' => '',
            'location' => '',
            'latitude' => 500,
            'longitude' => 'east',
            'description' => '',
            'start_date' => null,
            'end_date' => '2026-12-25',
            'status' => 'closed',
        ] as $field => $value) {
            $this->postJson('/api/road-closures', $this->payload([$field => $value]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors($field);
        }

        $this->assertDatabaseCount('road_closures', 0);
    }
}
