<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Community Feedback and Business Disruption Reporting, CB01 to CB07. */
class FeedbackSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private function complaint(array $overrides = []): array
    {
        return [
            'feedbackType' => 'complaint',
            'title' => 'Piling noise after 10 PM',
            'complaintCategory' => 'Construction Noise',
            'location' => 'Jalan Penang, George Town',
            'description' => 'Loud piling continues every night after 10 PM.',
            ...$overrides,
        ];
    }

    private function businessReport(array $overrides = []): array
    {
        return [
            'feedbackType' => 'business',
            'title' => 'Loading bay blocked by hoarding',
            'businessName' => 'Kedai Emas',
            'disruptionType' => 'Delivery & Loading Bay Obstructed',
            'location' => 'Jalan Utama, Bayan Baru',
            'description' => 'Delivery trucks cannot reach our loading bay.',
            ...$overrides,
        ];
    }

    public function test_cb01_user_can_submit_a_complaint(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/feedback', $this->complaint())->assertCreated();

        $feedback = Feedback::sole();
        $response->assertJsonPath('id', $feedback->id)
            ->assertJsonPath('reference_number', sprintf('FB-%04d', $feedback->id))
            ->assertJsonPath('user_id', $user->id)
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('complaintCategory', 'Construction Noise')
            ->assertJsonPath('businessName', null)
            ->assertJsonPath('attachment_url', null);
    }

    public function test_cb01_form_category_is_mapped_to_the_admin_filter_category(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/feedback', $this->complaint(['complaintCategory' => 'Pedestrian Safety & Crossings']))
            ->assertCreated()
            ->assertJsonPath('category', 'Pedestrian Safety')
            ->assertJsonPath('complaintCategory', 'Pedestrian Safety & Crossings');
    }

    public function test_cb01_user_cannot_set_owner_status_or_reference_number(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->postJson('/api/feedback', $this->complaint([
            'user_id' => $other->id,
            'status' => 'resolved',
            'reference_number' => 'FB-9999',
        ]))->assertCreated()
            ->assertJsonPath('user_id', $user->id)
            ->assertJsonPath('status', 'pending');

        $this->assertDatabaseMissing('feedback', ['reference_number' => 'FB-9999']);
    }

    public function test_cb01_admin_cannot_submit_feedback(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->postJson('/api/feedback', $this->complaint())
            ->assertForbidden()
            ->assertJsonPath('message', 'Administrator accounts cannot submit feedback.');

        $this->assertDatabaseCount('feedback', 0);
    }

    public function test_cb02_business_owner_can_submit_a_disruption_report(): void
    {
        $this->actingAs(User::factory()->businessOwner()->create())
            ->postJson('/api/feedback', $this->businessReport())
            ->assertCreated()
            ->assertJsonPath('feedbackType', 'business')
            ->assertJsonPath('category', 'Business Access')
            ->assertJsonPath('businessName', 'Kedai Emas')
            ->assertJsonPath('disruptionType', 'Delivery & Loading Bay Obstructed')
            ->assertJsonPath('complaintCategory', null);
    }

    /** The API accepts two spellings of the type field, so check that neither one skips the rule. */
    #[DataProvider('businessTypeFields')]
    public function test_cb02_resident_cannot_submit_a_disruption_report(array $typeFields): void
    {
        $report = $this->businessReport();
        unset($report['feedbackType']);

        $this->actingAs(User::factory()->create())
            ->postJson('/api/feedback', [...$report, ...$typeFields])
            ->assertForbidden()
            ->assertJsonPath('message', 'Only Business Owner accounts can submit a business disruption report.');

        $this->assertDatabaseCount('feedback', 0);
    }

    public static function businessTypeFields(): array
    {
        return [
            'camel case' => [['feedbackType' => 'business']],
            'snake case' => [['feedback_type' => 'business']],
            'empty camel case with snake case' => [['feedbackType' => null, 'feedback_type' => 'business']],
        ];
    }

    public function test_cb02_business_fields_are_required_and_checked(): void
    {
        $this->actingAs(User::factory()->businessOwner()->create())
            ->postJson('/api/feedback', $this->businessReport(['businessName' => '', 'disruptionType' => 'Unknown']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['businessName', 'disruptionType']);
    }

    public function test_cb02_business_owner_can_also_submit_a_normal_complaint(): void
    {
        $this->actingAs(User::factory()->businessOwner()->create())
            ->postJson('/api/feedback', $this->complaint(['businessName' => 'Ignored']))
            ->assertCreated()
            ->assertJsonPath('feedbackType', 'complaint')
            ->assertJsonPath('businessName', null);
    }

    #[DataProvider('invalidDetails')]
    public function test_cb03_location_and_details_are_validated(string $field, mixed $value): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/feedback', $this->complaint([$field => $value]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('feedback', 0);
    }

    public static function invalidDetails(): array
    {
        return [
            'unknown type' => ['feedbackType', 'other'],
            'no title' => ['title', ''],
            'long title' => ['title', str_repeat('a', 151)],
            'no category' => ['complaintCategory', ''],
            'unknown category' => ['complaintCategory', 'Unknown'],
            'category is not text' => ['complaintCategory', ['a', 'b']],
            'no location' => ['location', '   '],
            'no description' => ['description', ''],
            'short description' => ['description', str_repeat('a', 19)],
            'long description' => ['description', str_repeat('a', 2001)],
            'description is not text' => ['description', ['a', 'b']],
        ];
    }

    public function test_cb03_line_breaks_count_as_one_character(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/api/feedback', $this->complaint([
            'description' => str_repeat('a', 1000)."\r\n".str_repeat('b', 999),
        ]))->assertCreated();
    }

    public function test_cb04_large_photo_is_rejected_and_not_kept(): void
    {
        Storage::fake('local');

        $this->actingAs(User::factory()->create())
            ->post('/api/feedback', $this->complaint([
                'attachment' => UploadedFile::fake()->image('large.jpg')->size(5121),
            ]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('attachment');

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_cb05_history_shows_only_own_feedback_newest_first(): void
    {
        $user = User::factory()->create();
        $old = Feedback::factory()->for($user)->create();
        $old->forceFill(['created_at' => now()->subDay()])->save();
        $new = Feedback::factory()->for($user)->create();
        Feedback::factory()->create();

        $response = $this->actingAs($user)->getJson('/api/my-feedback')->assertOk();

        $this->assertSame([$new->id, $old->id], $response->json('*.id'));
    }

    public function test_cb06_and_cb07_owner_sees_status_and_responses_oldest_first(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create(['name' => 'Liaison Officer']);
        $feedback = Feedback::factory()->for($user)->create(['status' => 'in_progress']);

        $this->actingAs($admin);
        $this->postJson("/api/feedback/{$feedback->id}/responses", ['message' => 'First reply', 'actionTaken' => 'Warning issued'])->assertCreated();
        $this->postJson("/api/feedback/{$feedback->id}/responses", ['message' => 'Second reply'])->assertCreated();

        $this->actingAs($user)->getJson("/api/feedback/{$feedback->id}")
            ->assertOk()
            ->assertJsonPath('status', 'in_progress')
            ->assertJsonPath('responses.0.message', 'First reply')
            ->assertJsonPath('responses.0.admin_name', 'Liaison Officer')
            ->assertJsonPath('responses.0.actionTaken', 'Warning issued')
            ->assertJsonPath('responses.1.message', 'Second reply');
    }

    public function test_guest_gets_401(): void
    {
        $this->getJson('/api/my-feedback')->assertUnauthorized();
        $this->getJson('/api/feedback')->assertUnauthorized();
        $this->postJson('/api/feedback', $this->complaint())->assertUnauthorized();
    }

    public function test_feedback_is_readable_after_its_author_is_deleted(): void
    {
        $feedback = Feedback::factory()->create();
        $feedback->user->delete();

        $this->actingAs(User::factory()->admin()->create())
            ->getJson("/api/feedback/{$feedback->id}")
            ->assertOk()
            ->assertJsonPath('user_id', null)
            ->assertJsonPath('user', null);
    }
}
