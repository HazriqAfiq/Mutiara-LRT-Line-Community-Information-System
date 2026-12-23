<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string|null>
     */
    private function payload(array $changes = []): array
    {
        return [
            'title' => 'Night works at Gelugor',
            'category' => 'Public Notice',
            'location' => 'Gelugor, Penang',
            'description' => 'Night works will take place this week.',
            'start_date' => '2026-12-26',
            'end_date' => '2026-12-31',
            'status' => 'published',
            ...$changes,
        ];
    }

    public function test_visitors_and_users_only_see_published_announcements(): void
    {
        $published = Announcement::factory()->create();
        $hidden = [
            Announcement::factory()->create(['status' => 'draft']),
            Announcement::factory()->create(['status' => 'archived']),
        ];

        foreach ([null, User::factory()->create()] as $user) {
            if ($user) {
                Sanctum::actingAs($user);
            }

            $this->getJson('/api/announcements')
                ->assertOk()
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.id', $published->id)
                ->assertJsonPath('data.0.start_date', '2026-12-01');
            $this->getJson("/api/announcements/{$published->id}")->assertOk();

            foreach ($hidden as $announcement) {
                $this->getJson("/api/announcements/{$announcement->id}")->assertNotFound();
            }
        }
    }

    public function test_an_admin_token_shows_drafts_until_the_admin_is_suspended(): void
    {
        $draft = Announcement::factory()->create(['status' => 'draft']);
        $admin = User::factory()->admin()->create();
        $this->withToken($admin->createToken('web')->plainTextToken);

        $this->getJson('/api/announcements')->assertOk()->assertJsonPath('data.0.id', $draft->id);
        $this->getJson("/api/announcements/{$draft->id}")->assertOk()->assertJsonPath('data.status', 'draft');

        $admin->forceFill(['is_active' => false])->save();
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/announcements')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_admin_can_create_edit_and_delete_an_announcement(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $id = $this->postJson('/api/announcements', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.title', 'Night works at Gelugor')
            ->json('data.id');

        $this->putJson("/api/announcements/$id", $this->payload([
            'title' => 'Night works moved',
            'start_date' => null,
            'end_date' => null,
        ]))
            ->assertOk()
            ->assertJsonPath('data.title', 'Night works moved')
            ->assertJsonPath('data.end_date', null);

        $this->deleteJson("/api/announcements/$id")->assertNoContent();
        $this->getJson("/api/announcements/$id")->assertNotFound();
    }

    public function test_editing_keeps_the_picture(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $announcement = Announcement::factory()->create();
        $announcement->forceFill(['image_url' => '/images/hero_lrt.jpg'])->save();

        $this->putJson("/api/announcements/{$announcement->id}", $this->payload(['image_url' => 'https://example.com/x.png']))
            ->assertOk()
            ->assertJsonPath('data.image_url', '/images/hero_lrt.jpg');
    }

    public function test_only_admins_can_make_changes(): void
    {
        $announcement = Announcement::factory()->create();
        $requests = [
            ['POST', '/api/announcements'],
            ['PUT', "/api/announcements/{$announcement->id}"],
            ['DELETE', "/api/announcements/{$announcement->id}"],
        ];

        foreach ($requests as [$method, $url]) {
            $this->json($method, $url, $this->payload())->assertUnauthorized();
        }

        Sanctum::actingAs(User::factory()->create());
        foreach ($requests as [$method, $url]) {
            $this->json($method, $url, $this->payload())->assertForbidden();
        }

        $this->assertDatabaseCount('announcements', 1);
    }

    public function test_invalid_announcements_are_rejected(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        foreach ([
            'title' => '',
            'category' => 'Gossip',
            'location' => null,
            'description' => '',
            'start_date' => '26/12/2026',
            'end_date' => '2026-12-25',
            'status' => 'deleted',
        ] as $field => $value) {
            $this->postJson('/api/announcements', $this->payload([$field => $value]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors($field);
        }

        // An end date without a start date is allowed by the form.
        $this->postJson('/api/announcements', $this->payload(['start_date' => null]))->assertCreated();
        $this->assertDatabaseCount('announcements', 1);
    }
}
