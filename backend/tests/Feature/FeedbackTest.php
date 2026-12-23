<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\FeedbackResponse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FeedbackTest extends TestCase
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
        $user = Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/feedback', $this->complaint())->assertCreated();

        $feedback = Feedback::sole();
        $response->assertJsonPath('data.id', $feedback->id)
            ->assertJsonPath('data.reference_number', sprintf('FB-%04d', $feedback->id))
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.complaintCategory', 'Construction Noise')
            ->assertJsonPath('data.businessName', null)
            ->assertJsonPath('data.attachment_url', null);
    }

    public function test_cb01_form_category_is_mapped_to_the_admin_filter_category(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/feedback', $this->complaint(['complaintCategory' => 'Pedestrian Safety & Crossings']))
            ->assertCreated()
            ->assertJsonPath('data.category', 'Pedestrian Safety')
            ->assertJsonPath('data.complaintCategory', 'Pedestrian Safety & Crossings');
    }

    public function test_cb01_user_cannot_set_owner_status_or_reference_number(): void
    {
        $user = Sanctum::actingAs(User::factory()->create());
        $other = User::factory()->create();

        $this->postJson('/api/feedback', $this->complaint([
            'user_id' => $other->id,
            'status' => 'resolved',
            'reference_number' => 'FB-9999',
        ]))->assertCreated()
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseMissing('feedback', ['reference_number' => 'FB-9999']);
    }

    public function test_cb02_business_owner_can_submit_a_disruption_report(): void
    {
        Sanctum::actingAs(User::factory()->businessOwner()->create());

        $this->postJson('/api/feedback', $this->businessReport())
            ->assertCreated()
            ->assertJsonPath('data.feedbackType', 'business')
            ->assertJsonPath('data.category', 'Business Access')
            ->assertJsonPath('data.businessName', 'Kedai Emas')
            ->assertJsonPath('data.disruptionType', 'Delivery & Loading Bay Obstructed')
            ->assertJsonPath('data.complaintCategory', null);
    }

    public function test_cb02_resident_cannot_submit_a_disruption_report(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/feedback', $this->businessReport())
            ->assertForbidden()
            ->assertJsonPath('message', 'Only Business Owner accounts can submit a business disruption report.');

        $this->assertDatabaseCount('feedback', 0);
    }

    public function test_cb02_business_fields_are_required(): void
    {
        Sanctum::actingAs(User::factory()->businessOwner()->create());

        $this->postJson('/api/feedback', $this->businessReport(['businessName' => '', 'disruptionType' => 'Unknown']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['businessName', 'disruptionType']);
    }

    public function test_business_owner_can_also_submit_a_normal_complaint(): void
    {
        Sanctum::actingAs(User::factory()->businessOwner()->create());

        $this->postJson('/api/feedback', $this->complaint(['businessName' => 'Ignored']))
            ->assertCreated()
            ->assertJsonPath('data.feedbackType', 'complaint')
            ->assertJsonPath('data.businessName', null);
    }

    #[DataProvider('invalidDetails')]
    public function test_cb03_location_and_details_are_validated(string $field, mixed $value): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/feedback', $this->complaint([$field => $value]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('feedback', 0);
    }

    public static function invalidDetails(): array
    {
        return [
            'no type' => ['feedbackType', ''],
            'no title' => ['title', ''],
            'long title' => ['title', str_repeat('a', 151)],
            'unknown category' => ['complaintCategory', 'Unknown'],
            'no location' => ['location', '   '],
            'no description' => ['description', ''],
            'short description' => ['description', str_repeat('a', 19)],
            'long description' => ['description', str_repeat('a', 2001)],
            'description is not text' => ['description', ['a', 'b']],
        ];
    }

    public function test_cb03_line_breaks_count_as_one_character(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/feedback', $this->complaint([
            'description' => str_repeat('a', 1000)."\r\n".str_repeat('b', 999),
        ]))->assertCreated();
    }

    public function test_cb04_photo_is_stored(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create());

        $response = $this->post('/api/feedback', $this->complaint([
            'photo' => UploadedFile::fake()->image('site.jpg')->size(5120),
        ]))->assertCreated();

        $path = Feedback::sole()->attachment_path;
        Storage::disk('public')->assertExists($path);
        $this->assertStringEndsWith('/storage/'.$path, $response->json('data.attachment_url'));
    }

    public function test_cb04_wrong_type_or_large_photo_is_rejected(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create());

        foreach ([
            UploadedFile::fake()->create('report.pdf', 10, 'application/pdf'),
            UploadedFile::fake()->image('large.jpg')->size(5121),
        ] as $file) {
            $this->post('/api/feedback', $this->complaint(['photo' => $file]), ['Accept' => 'application/json'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('photo');
        }

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_cb05_history_shows_only_own_feedback_newest_first(): void
    {
        $user = Sanctum::actingAs(User::factory()->create());
        $old = Feedback::factory()->for($user)->create(['created_at' => now()->subDay()]);
        $new = Feedback::factory()->for($user)->create();
        Feedback::factory()->create();

        $response = $this->getJson('/api/feedback')->assertOk();

        $this->assertSame([$new->id, $old->id], $response->json('data.*.id'));
    }

    public function test_cb06_and_cb07_owner_sees_status_and_responses(): void
    {
        $user = Sanctum::actingAs(User::factory()->create());
        $admin = User::factory()->admin()->create(['name' => 'Liaison Officer']);
        $feedback = Feedback::factory()->for($user)->create(['status' => 'in_progress']);
        $second = FeedbackResponse::factory()->for($feedback)->for($admin, 'admin')->create();
        $first = FeedbackResponse::factory()->for($feedback)->for($admin, 'admin')
            ->create(['created_at' => now()->subDay(), 'action_taken' => 'Warning issued']);

        $response = $this->getJson("/api/feedback/{$feedback->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'in_progress')
            ->assertJsonPath('data.responses.0.admin_name', 'Liaison Officer')
            ->assertJsonPath('data.responses.0.actionTaken', 'Warning issued')
            ->assertJsonMissingPath('data.user');
        $this->assertSame([$first->id, $second->id], $response->json('data.responses.*.id'));

        $list = $this->getJson("/api/feedback/{$feedback->id}/responses")->assertOk();
        $this->assertSame([$first->id, $second->id], $list->json('data.*.id'));
    }

    public function test_user_cannot_view_feedback_of_another_user(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $feedback = Feedback::factory()->create();

        $this->getJson("/api/feedback/{$feedback->id}")->assertForbidden();
        $this->getJson("/api/feedback/{$feedback->id}/responses")->assertForbidden();
        $this->getJson('/api/feedback/999999')->assertNotFound();
    }

    public function test_guest_gets_401_even_without_a_json_header(): void
    {
        $this->get('/api/feedback')->assertUnauthorized()->assertJsonStructure(['message']);
        $this->post('/api/feedback', $this->complaint())->assertUnauthorized();
        $this->get('/api/admin/feedback')->assertUnauthorized();
    }

    public function test_feedback_is_kept_when_its_author_is_deleted(): void
    {
        $feedback = Feedback::factory()->create();
        $feedback->user->delete();

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson("/api/feedback/{$feedback->id}")
            ->assertOk()
            ->assertJsonPath('data.user_id', null)
            ->assertJsonPath('data.user', null);
    }
}
