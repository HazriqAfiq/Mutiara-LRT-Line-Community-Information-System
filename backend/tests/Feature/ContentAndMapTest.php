<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\RoadClosure;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContentAndMapTest extends TestCase
{
    use RefreshDatabase;

    protected function createAdmin(): User
    {
        $role = Role::firstOrCreate(
            ['slug' => 'admin'],
            ['name' => 'Administrator', 'description' => 'Admin role']
        );

        return User::create([
            'name' => 'Admin User',
            'email' => 'admin-content@example.test',
            'password' => Hash::make('AdminPass123!'),
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    public function test_draft_announcements_are_hidden_from_public_and_visible_to_admin(): void
    {
        $admin = $this->createAdmin();

        $published = Announcement::create([
            'title' => 'Public Piling Update',
            'description' => 'Foundation piling continues at Station S01.',
            'category' => 'Construction Progress',
            'location' => 'Komtar',
            'phase' => 'Phase 1',
            'milestone' => 'Substructure Piling',
            'progress_percentage' => 35,
            'status' => 'published',
            'created_by' => $admin->id,
        ]);

        $draft = Announcement::create([
            'title' => 'Internal Draft Notice',
            'description' => 'Confidential scheduling draft not yet approved.',
            'category' => 'Public Notice',
            'location' => 'Jelutong',
            'status' => 'draft',
            'created_by' => $admin->id,
        ]);

        // Public list shows only published
        $publicList = $this->getJson('/api/announcements')->assertOk()->json();
        $ids = array_column($publicList, 'id');
        $this->assertContains($published->id, $ids);
        $this->assertNotContains($draft->id, $ids);

        // Public direct read of draft is denied / not found
        $this->getJson("/api/announcements/{$draft->id}")->assertNotFound();

        // Admin sees both published and draft
        $adminList = $this->actingAs($admin)->getJson('/api/announcements')->assertOk()->json();
        $adminIds = array_column($adminList, 'id');
        $this->assertContains($draft->id, $adminIds);

        $this->actingAs($admin)->getJson("/api/announcements/{$draft->id}")
            ->assertOk()
            ->assertJsonPath('status', 'draft');

        // Publish via update makes it publicly accessible
        $this->actingAs($admin)->putJson("/api/announcements/{$draft->id}", [
            'title' => 'Published Notice',
            'description' => $draft->description,
            'category' => $draft->category,
            'location' => $draft->location,
            'status' => 'published',
        ])->assertOk()->assertJsonPath('status', 'published');

        $this->getJson("/api/announcements/{$draft->id}")->assertOk();
    }

    public function test_road_closure_crud_drives_map_markers_and_skips_unmapped_rows(): void
    {
        $admin = $this->createAdmin();

        $withCoords = $this->actingAs($admin)->postJson('/api/road-closures', [
            'title' => 'Macalister Night Detour',
            'road_name' => 'Jalan Macalister',
            'location' => 'George Town',
            'description' => 'Overnight lane closure for utility diversion.',
            'start_date' => '2026-12-23',
            'end_date' => '2026-12-28',
            'alternative_route' => 'Use Jalan Burma bypass.',
            'pedestrian_access' => 'Escorted north walkway remains open.',
            'status' => 'active',
            'latitude' => 5.4175,
            'longitude' => 100.3282,
        ])->assertCreated()->json();

        $withoutCoords = $this->actingAs($admin)->postJson('/api/road-closures', [
            'title' => 'General Corridor Advisory',
            'road_name' => 'Tun Dr Lim Chong Eu',
            'location' => 'Jelutong Corridor',
            'description' => 'Temporary shoulder tapering without fixed pin.',
            'start_date' => '2026-12-24',
            'end_date' => '2026-12-29',
            'status' => 'scheduled',
        ])->assertCreated()->json();

        // Both appear in road closures list
        $closures = $this->getJson('/api/road-closures')->assertOk()->json();
        $closureIds = array_column($closures, 'id');
        $this->assertContains($withCoords['id'], $closureIds);
        $this->assertContains($withoutCoords['id'], $closureIds);

        // Only the coordinated closure appears on map locations with numeric coords
        $mapLocations = $this->getJson('/api/map/locations')->assertOk()->json();
        $closureMarkers = array_values(array_filter(
            $mapLocations,
            fn ($item) => ($item['type'] ?? null) === 'road_closure'
        ));

        $markerClosureIds = array_column($closureMarkers, 'road_closure_id');
        $this->assertContains($withCoords['id'], $markerClosureIds);
        $this->assertNotContains($withoutCoords['id'], $markerClosureIds);

        $matched = collect($closureMarkers)->firstWhere('road_closure_id', $withCoords['id']);
        $this->assertIsFloat($matched['latitude'] + 0.0);
        $this->assertSame(5.4175, (float) $matched['latitude']);
        $this->assertSame(100.3282, (float) $matched['longitude']);

        // Paired coordinate validation rejects latitude without longitude
        $this->actingAs($admin)->postJson('/api/road-closures', [
            'title' => 'Broken Coordinates',
            'road_name' => 'Jalan Penang',
            'location' => 'Komtar',
            'description' => 'Missing longitude.',
            'start_date' => '2026-12-24',
            'end_date' => '2026-12-25',
            'latitude' => 5.414,
        ])->assertStatus(422);

        $this->assertDatabaseCount(RoadClosure::class, 2);
    }

    public function test_admin_can_upload_replace_and_delete_announcement_image_with_draft_privacy(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();

        $png1 = UploadedFile::fake()->createWithContent(
            'site_progress.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=')
        );

        // Upload draft announcement image
        $created = $this->actingAs($admin)->post('/api/announcements', [
            'title' => 'Viaduct Span 4 Piling',
            'description' => 'Span 4 structural piling update.',
            'category' => 'Construction Progress',
            'location' => 'Komtar',
            'status' => 'draft',
            'image' => $png1,
        ], ['Accept' => 'application/json']);

        $created->assertCreated()->assertJsonPath('has_uploaded_image', true);
        $annId = $created->json('id');
        $announcement = Announcement::findOrFail($annId);
        $firstPath = $announcement->image_path;

        $this->assertNotNull($firstPath);
        Storage::disk('local')->assertExists($firstPath);

        // Draft image hidden from public, visible to admin
        $this->app['auth']->forgetGuards();
        $this->get("/api/announcements/{$annId}/image")->assertNotFound();
        $this->actingAs($admin)->get("/api/announcements/{$annId}/image")->assertOk();

        // Replace image and publish via _method=PUT
        $png2 = UploadedFile::fake()->createWithContent(
            'site_progress_v2.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=')
        );

        $this->actingAs($admin)->post("/api/announcements/{$annId}", [
            '_method' => 'PUT',
            'status' => 'published',
            'image' => $png2,
        ], ['Accept' => 'application/json'])->assertOk();

        $announcement->refresh();
        $secondPath = $announcement->image_path;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($secondPath);

        // Published image accessible publicly
        $this->app['auth']->forgetGuards();
        $this->get("/api/announcements/{$annId}/image")->assertOk();

        // Deleting announcement removes image file from disk
        $this->actingAs($admin)->deleteJson("/api/announcements/{$annId}")->assertOk();
        Storage::disk('local')->assertMissing($secondPath);
    }
}
