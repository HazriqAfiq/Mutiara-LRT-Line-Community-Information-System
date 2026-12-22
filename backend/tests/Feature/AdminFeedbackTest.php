<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\FeedbackResponse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_all_feedback_with_the_submitter(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $feedback = Feedback::factory()->count(2)->create();

        $this->getJson('/api/admin/feedback')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.user.email', $feedback[1]->user->email);
    }

    public function test_admin_details_include_the_submitter_and_their_feedback_count(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $user = User::factory()->create();
        $feedback = Feedback::factory()->count(3)->for($user)->create()->first();

        $this->getJson("/api/feedback/{$feedback->id}")
            ->assertOk()
            ->assertJsonPath('data.user.name', $user->name)
            ->assertJsonPath('data.user.feedback_count', 3);
    }

    public function test_status_change_is_visible_to_the_owner(): void
    {
        $feedback = Feedback::factory()->create();

        Sanctum::actingAs(User::factory()->admin()->create());
        foreach (['in_progress', 'resolved', 'pending'] as $status) {
            $this->patchJson("/api/admin/feedback/{$feedback->id}/status", ['status' => $status])
                ->assertOk()
                ->assertJsonPath('data.status', $status);
        }
        $this->patchJson("/api/admin/feedback/{$feedback->id}/status", ['status' => 'closed'])
            ->assertUnprocessable();
        $this->patchJson("/api/admin/feedback/{$feedback->id}/status", ['status' => 'resolved'])->assertOk();

        Sanctum::actingAs($feedback->user);
        $this->getJson("/api/feedback/{$feedback->id}")->assertJsonPath('data.status', 'resolved');
    }

    public function test_admin_can_add_and_edit_a_response(): void
    {
        $admin = Sanctum::actingAs(User::factory()->admin()->create());
        $feedback = Feedback::factory()->create();

        $id = $this->postJson("/api/admin/feedback/{$feedback->id}/responses", [
            'message' => 'We are investigating.',
            'actionTaken' => '',
        ])->assertCreated()
            ->assertJsonPath('data.admin_id', $admin->id)
            ->assertJsonPath('data.admin_name', $admin->name)
            ->assertJsonPath('data.actionTaken', null)
            ->json('data.id');

        $this->putJson("/api/admin/feedback-responses/{$id}", [
            'message' => 'Inspection completed.',
            'actionTaken' => 'Barriers installed',
        ])->assertOk()
            ->assertJsonPath('data.message', 'Inspection completed.')
            ->assertJsonPath('data.actionTaken', 'Barriers installed');

        $this->postJson("/api/admin/feedback/{$feedback->id}/responses", ['message' => ' '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message');
    }

    public function test_normal_user_cannot_use_admin_endpoints(): void
    {
        $user = Sanctum::actingAs(User::factory()->businessOwner()->create());
        $feedback = Feedback::factory()->for($user)->create();
        $response = FeedbackResponse::factory()->for($feedback)->create();

        $this->getJson('/api/admin/feedback')->assertForbidden();
        $this->patchJson("/api/admin/feedback/{$feedback->id}/status", ['status' => 'resolved'])->assertForbidden();
        $this->postJson("/api/admin/feedback/{$feedback->id}/responses", ['message' => 'Hi'])->assertForbidden();
        $this->putJson("/api/admin/feedback-responses/{$response->id}", ['message' => 'Hi'])->assertForbidden();

        $this->assertSame('pending', $feedback->fresh()->status);
        $this->assertDatabaseCount('feedback_responses', 1);
    }

    public function test_admin_cannot_submit_feedback(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/feedback', ['feedbackType' => 'complaint'])->assertForbidden();
    }
}
