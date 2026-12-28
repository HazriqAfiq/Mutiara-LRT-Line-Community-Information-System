<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedbackAdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_all_feedback_with_the_submitter(): void
    {
        $feedback = Feedback::factory()->count(2)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->getJson('/api/feedback')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.user.email', $feedback[1]->user->email);
    }

    public function test_status_change_is_visible_to_the_owner(): void
    {
        $feedback = Feedback::factory()->create();

        $this->actingAs(User::factory()->admin()->create());
        foreach (['in_progress', 'resolved', 'pending', 'resolved'] as $status) {
            $this->patchJson("/api/feedback/{$feedback->id}/status", ['status' => $status])
                ->assertOk()
                ->assertJsonPath('status', $status);
        }
        $this->patchJson("/api/feedback/{$feedback->id}/status", ['status' => 'closed'])->assertUnprocessable();

        $this->actingAs($feedback->user)
            ->getJson("/api/feedback/{$feedback->id}")
            ->assertJsonPath('status', 'resolved');
    }

    public function test_admin_can_edit_a_response_but_not_empty_it(): void
    {
        $feedback = Feedback::factory()->create();
        $this->actingAs(User::factory()->admin()->create());

        $id = $this->postJson("/api/feedback/{$feedback->id}/responses", ['message' => 'We are investigating.'])
            ->assertCreated()
            ->json('response.id');

        $this->putJson("/api/feedback-responses/{$id}", [
            'message' => 'Inspection completed.',
            'actionTaken' => 'Barriers installed',
        ])->assertOk()
            ->assertJsonPath('message', 'Inspection completed.')
            ->assertJsonPath('actionTaken', 'Barriers installed');

        $this->postJson("/api/feedback/{$feedback->id}/responses", ['message' => ' '])->assertUnprocessable();
    }

    public function test_normal_user_cannot_use_admin_endpoints(): void
    {
        $user = User::factory()->businessOwner()->create();
        $feedback = Feedback::factory()->for($user)->create();
        Feedback::factory()->create();

        $this->actingAs($user);
        // The list is shared with admins, but a normal user only gets their own feedback.
        $this->getJson('/api/feedback')->assertOk()->assertJsonCount(1);
        $this->patchJson("/api/feedback/{$feedback->id}/status", ['status' => 'resolved'])->assertForbidden();
        $this->postJson("/api/feedback/{$feedback->id}/responses", ['message' => 'Hi'])->assertForbidden();
        $this->putJson('/api/feedback-responses/1', ['message' => 'Hi'])->assertForbidden();

        $this->assertSame('pending', $feedback->fresh()->status);
        $this->assertDatabaseCount('feedback_responses', 0);
    }

    public function test_only_admins_can_use_reports(): void
    {
        $this->getJson('/api/reports')->assertUnauthorized();

        $this->actingAs(User::factory()->create());
        $this->getJson('/api/reports')->assertForbidden();
        $this->postJson('/api/reports', ['title' => 'December report'])->assertForbidden();
        $this->assertDatabaseCount('feedback_reports', 0);
    }

    public function test_report_works_without_any_feedback(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->postJson('/api/reports', ['title' => 'December report'])
            ->assertCreated()
            ->assertJsonPath('totalFeedback', 0)
            ->assertJsonPath('resolutionRate', 0);
    }

    public function test_report_ignores_counts_sent_by_the_browser(): void
    {
        Feedback::factory()->create();
        Feedback::factory()->create([
            'status' => 'resolved',
            'feedback_type' => 'business',
            'category' => 'Business Access',
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->postJson('/api/reports', ['title' => 'December report', 'total_feedback' => 99])
            ->assertCreated()
            ->assertJsonPath('totalFeedback', 2)
            ->assertJsonPath('businessFeedbackCount', 1)
            ->assertJsonPath('residentComplaintCount', 1)
            ->assertJsonPath('resolutionRate', 50)
            ->assertJsonPath('categoryCounts', ['Construction Noise' => 1, 'Business Access' => 1]);
    }
}
