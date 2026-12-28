<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\FeedbackStatusHistory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FeedbackAndWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function validOnePixelPng(): string
    {
        return base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII='
        );
    }

    public function test_feedback_submission_photo_privacy_and_validation(): void
    {
        Storage::fake('local');

        $userRole = Role::firstOrCreate(['slug' => 'user'], ['name' => 'Community User']);
        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator']);

        $owner = User::create([
            'name' => 'Owner User',
            'email' => 'owner@example.test',
            'password' => Hash::make('UserPass123!'),
            'role_id' => $userRole->id,
            'community_type' => 'Business Owner',
            'is_active' => true,
        ]);

        $other = User::create([
            'name' => 'Other User',
            'email' => 'other@example.test',
            'password' => Hash::make('UserPass123!'),
            'role_id' => $userRole->id,
            'is_active' => true,
        ]);

        $admin = User::create([
            'name' => 'Liaison Admin',
            'email' => 'liaison@example.test',
            'password' => Hash::make('AdminPass123!'),
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);

        // Invalid non-image file is rejected cleanly
        $invalidFile = UploadedFile::fake()->create('script.txt', 10, 'text/plain');
        $this->actingAs($owner)->post('/api/feedback', [
            'feedbackType' => 'complaint',
            'complaintCategory' => 'Construction Noise',
            'title' => 'Bad Attachment Attempt',
            'location' => 'Komtar',
            'description' => 'Detailed noise description that exceeds twenty characters.',
            'attachment' => $invalidFile,
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors(['attachment']);

        $this->assertDatabaseCount('supporting_photos', 0);

        // Business feedback requires businessName & disruptionType
        $this->actingAs($owner)->postJson('/api/feedback', [
            'feedbackType' => 'business',
            'title' => 'Missing Business Info',
            'location' => 'Jelutong',
            'description' => 'Detailed business description that exceeds twenty characters.',
        ])->assertStatus(422)->assertJsonValidationErrors(['businessName', 'disruptionType']);

        // Valid complaint submission with PNG attachment
        $validPng = UploadedFile::fake()->createWithContent('site.png', $this->validOnePixelPng());
        $created = $this->actingAs($owner)->post('/api/feedback', [
            'feedbackType' => 'complaint',
            'complaintCategory' => 'Construction Noise',
            'title' => 'Night Piling Noise Near Residence',
            'location' => 'Bandar Sri Pinang',
            'description' => 'Heavy piling vibration occurred past 11:30 PM near residential block.',
            'attachment' => $validPng,
        ], ['Accept' => 'application/json']);

        $created->assertCreated()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('user_id', $owner->id);

        $data = $created->json();
        $this->assertMatchesRegularExpression('/^FB-\d{4}$/', $data['reference_number']);
        $photoId = $data['photo']['id'];

        // Owner and admin can read ticket & photo; other user is denied (403)
        $this->actingAs($owner)->get("/api/supporting-photos/{$photoId}")->assertOk();
        $this->actingAs($admin)->get("/api/supporting-photos/{$photoId}")->assertOk();

        $this->actingAs($other)->getJson("/api/feedback/{$data['id']}")->assertForbidden();
        $this->actingAs($other)->getJson("/api/feedback/{$data['id']}/responses")->assertForbidden();
        $this->actingAs($other)->get("/api/supporting-photos/{$photoId}", ['Accept' => 'application/json'])->assertForbidden();
    }

    public function test_atomic_admin_reply_rollback_and_status_history(): void
    {
        $userRole = Role::firstOrCreate(['slug' => 'user'], ['name' => 'Community User']);
        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator']);

        $citizen = User::create([
            'name' => 'Faridah Ali',
            'email' => 'faridah@example.test',
            'password' => Hash::make('UserPass123!'),
            'role_id' => $userRole->id,
            'is_active' => true,
        ]);

        $admin = User::create([
            'name' => 'Chief Liaison',
            'email' => 'chief@example.test',
            'password' => Hash::make('AdminPass123!'),
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);

        $ticket = Feedback::create([
            'reference_number' => 'FB-0500',
            'user_id' => $citizen->id,
            'title' => 'Walkway Lighting Failure',
            'category' => 'Pedestrian Safety',
            'feedback_type' => 'complaint',
            'complaint_category' => 'Pedestrian Safety',
            'location' => 'USM Gate 1',
            'description' => 'Temporary covered walkway solar lights stopped working last night.',
            'status' => 'pending',
        ]);

        FeedbackStatusHistory::create([
            'feedback_id' => $ticket->id,
            'from_status' => null,
            'to_status' => 'pending',
            'changed_by' => $citizen->id,
            'note' => 'Ticket logged',
            'changed_at' => now()->utc(),
        ]);

        // Force failure inside FeedbackStatusHistory::creating to verify full transaction rollback
        FeedbackStatusHistory::creating(function () {
            throw new \RuntimeException('Simulated status audit failure');
        });

        try {
            $res = $this->actingAs($admin)->postJson("/api/feedback/{$ticket->id}/responses", [
                'message' => 'This reply should roll back cleanly.',
                'actionTaken' => 'Scheduled electrician.',
                'status' => 'in_progress',
            ]);
            $res->assertStatus(500);
        } finally {
            FeedbackStatusHistory::flushEventListeners();
        }

        // Verify neither response nor status update persisted
        $this->assertDatabaseCount('feedback_responses', 0);
        $this->assertSame('pending', $ticket->fresh()->status);

        // Normal atomic reply + status transition creates exactly 1 response & 1 status history row
        $ok = $this->actingAs($admin)->postJson("/api/feedback/{$ticket->id}/responses", [
            'message' => 'Contractor replaced faulty solar battery bank.',
            'actionTaken' => 'Replaced battery pack and tested dusk sensor.',
            'status' => 'in_progress',
        ]);

        $ok->assertCreated()
            ->assertJsonPath('feedback.status', 'in_progress')
            ->assertJsonCount(1, 'feedback.responses')
            ->assertJsonCount(2, 'feedback.status_histories');

        $this->assertDatabaseCount('feedback_responses', 1);
        $this->assertDatabaseCount('feedback_status_histories', 2);

        // Filter search finds by submitter name and location
        $this->actingAs($admin)
            ->getJson('/api/feedback?search=Faridah&location=USM&with_meta=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.in_progress', 1)
            ->assertJsonPath('data.0.reference_number', 'FB-0500');
    }

    public function test_repeatable_seeder_dashboard_counts_and_immutable_reports(): void
    {
        // Clean baseline seeding twice verifies repeatable firstOrCreate idempotence
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('users', 4);
        $this->assertDatabaseCount('announcements', 4);
        $this->assertDatabaseCount('road_closures', 3);
        $this->assertDatabaseCount('feedback', 10);
        $this->assertDatabaseCount('feedback_responses', 4);
        $this->assertDatabaseCount('stations', 16);
        $this->assertDatabaseCount('construction_zones', 4);
        $this->assertDatabaseCount('route_points', 16);

        $admin = User::where('email', 'admin@demo.test')->firstOrFail();

        // Expected untouched seed KPIs: 10 total, 5 pending, 3 in_progress, 2 resolved (20%)
        $this->actingAs($admin)->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('totalComplaints', 10)
            ->assertJsonPath('pendingComplaints', 5)
            ->assertJsonPath('inProgressComplaints', 3)
            ->assertJsonPath('resolvedComplaints', 2)
            ->assertJsonPath('resolutionRate', 20);

        // Save a snapshot. The number follows the table id, which other tests also use up.
        $snapshot = $this->actingAs($admin)->postJson('/api/reports', [
            'title' => 'Baseline Snapshot Audit',
        ])->assertCreated()
            ->assertJsonPath('totalFeedback', 10)
            ->assertJsonPath('resolvedFeedback', 2)
            ->assertJsonPath('resolutionRate', 20)
            ->json();
        $this->assertMatchesRegularExpression('/^REP-\d{4}$/', $snapshot['reportId']);

        // Change one pending ticket to in_progress -> expect 4 pending, 4 in_progress, 2 resolved, 10 total
        $pendingTicket = Feedback::where('status', 'pending')->firstOrFail();
        $this->actingAs($admin)->patchJson("/api/feedback/{$pendingTicket->id}/status", [
            'status' => 'in_progress',
        ])->assertOk();

        $this->actingAs($admin)->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('totalComplaints', 10)
            ->assertJsonPath('pendingComplaints', 4)
            ->assertJsonPath('inProgressComplaints', 4)
            ->assertJsonPath('resolvedComplaints', 2);

        // Add another complaint and confirm the snapshot stayed immutable
        $user = User::where('email', 'user@demo.test')->firstOrFail();
        $this->actingAs($user)->postJson('/api/feedback', [
            'feedbackType' => 'complaint',
            'complaintCategory' => 'Other',
            'title' => 'Post-snapshot complaint',
            'location' => 'Komtar',
            'description' => 'New complaint filed after snapshot generation to verify immutability.',
        ])->assertCreated();

        $this->actingAs($admin)->getJson("/api/reports/{$snapshot['reportId']}")
            ->assertOk()
            ->assertJsonPath('totalFeedback', 10)
            ->assertJsonPath('resolvedFeedback', 2);
    }
}
