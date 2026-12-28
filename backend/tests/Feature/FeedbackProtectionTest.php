<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FeedbackProtectionTest extends TestCase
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

    public function test_resident_cannot_become_a_business_owner_through_the_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->putJson('/api/user/profile', [
            'name' => 'New Name',
            'communityType' => 'Business Owner',
            'community_type' => 'Business Owner',
        ])->assertOk()
            ->assertJsonPath('name', 'New Name')
            ->assertJsonPath('communityType', 'Resident');

        $this->actingAs($user->fresh())->postJson('/api/feedback', $this->complaint([
            'feedbackType' => 'business',
            'businessName' => 'Kedai Emas',
            'disruptionType' => 'Customer Parking Space Loss',
        ]))->assertForbidden();
    }

    public function test_business_owner_keeps_their_account_type_after_a_profile_update(): void
    {
        $owner = User::factory()->businessOwner()->create();

        $this->actingAs($owner)
            ->putJson('/api/user/profile', ['name' => 'New Name', 'communityType' => 'Resident'])
            ->assertOk()
            ->assertJsonPath('communityType', 'Business Owner');
    }

    public function test_admin_can_still_change_an_account_type(): void
    {
        $user = User::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->putJson("/api/users/{$user->id}", ['communityType' => 'Business Owner'])
            ->assertOk()
            ->assertJsonPath('communityType', 'Business Owner');
    }

    public function test_another_user_cannot_read_replies_history_or_photos(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $feedback = $this->actingAs($owner)->post('/api/feedback', $this->complaint([
            'attachment' => UploadedFile::fake()->image('site.jpg'),
        ]), ['Accept' => 'application/json'])->assertCreated()->json();
        $photo = "/api/supporting-photos/{$feedback['photo']['id']}";

        $response = $this->get($photo)->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $this->actingAs(User::factory()->create());
        $this->getJson("/api/feedback/{$feedback['id']}")
            ->assertForbidden()
            ->assertJsonMissingPath('status_histories')
            ->assertJsonMissingPath('responses');
        $this->getJson("/api/feedback/{$feedback['id']}/responses")->assertForbidden();
        $this->getJson($photo)->assertForbidden();
        $this->getJson('/api/my-feedback')->assertOk()->assertExactJson([]);
    }

    public function test_submission_ignores_protected_fields(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $id = $this->actingAs($user)->postJson('/api/feedback', $this->complaint([
            'id' => 900,
            'user_id' => $admin->id,
            'status' => 'resolved',
            'reference_number' => 'FB-9999',
            'admin_id' => $admin->id,
            'admin_name' => 'Fake Admin',
            'responses' => [['message' => 'Fake reply']],
            'created_at' => '2020-01-01',
        ]))->assertCreated()->json('id');

        $saved = Feedback::sole();
        $this->assertSame([$id, $user->id, 'pending'], [$saved->id, $saved->user_id, $saved->status]);
        $this->assertNotSame('FB-9999', $saved->reference_number);
        $this->assertTrue($saved->created_at->isToday());
        $this->assertDatabaseCount('feedback_responses', 0);
    }

    public function test_form_from_another_account_is_not_saved_under_this_account(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();

        $this->actingAs($second);
        $this->postJson('/api/feedback', $this->complaint(['accountId' => $first->id]))->assertConflict();
        $this->postJson('/api/feedback', $this->complaint(['accountId' => ['x']]))->assertConflict();
        $this->assertDatabaseCount('feedback', 0);

        $this->postJson('/api/feedback', $this->complaint(['accountId' => $second->id]))
            ->assertCreated()
            ->assertJsonPath('user_id', $second->id);
    }

    public function test_expired_session_is_rejected_and_saves_nothing(): void
    {
        $user = User::factory()->create();
        $browser = ['Origin' => config('app.frontend_url', 'http://localhost:5173')];
        $login = $this->withHeaders($browser)
            ->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk();
        $cookie = config('session.cookie');
        $this->withCredentials()->withCookie($cookie, $login->getCookie($cookie)->getValue());

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/user')->assertOk();

        DB::table('sessions')->delete();
        $this->app['auth']->forgetGuards();
        $this->app['session']->driver()->flush();

        $this->postJson('/api/feedback', $this->complaint())->assertUnauthorized();
        $this->assertDatabaseCount('feedback', 0);
    }

    public function test_guest_gets_401_without_a_json_header(): void
    {
        $this->get('/api/supporting-photos/1')->assertUnauthorized();
        $this->get('/api/feedback')->assertUnauthorized();
    }

    public function test_sixth_report_in_ten_minutes_is_limited_for_that_user_only(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        foreach (range(1, 5) as $i) {
            $this->postJson('/api/feedback', $this->complaint())->assertCreated();
        }

        $limited = $this->postJson('/api/feedback', $this->complaint())->assertTooManyRequests();
        $limited->assertHeader('Retry-After')
            ->assertJsonPath('message', 'You have sent several reports in a short time. Please try again in 10 minutes.');
        $this->assertGreaterThan(0, $limited->json('retry_after'));
        $this->assertDatabaseCount('feedback', 5);

        $this->actingAs(User::factory()->create())
            ->postJson('/api/feedback', $this->complaint())->assertCreated();

        $this->travel(11)->minutes();
        $this->actingAs($user)->postJson('/api/feedback', $this->complaint())->assertCreated();
    }

    public function test_form_errors_do_not_use_up_the_report_limit(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (range(1, 8) as $i) {
            $this->postJson('/api/feedback', $this->complaint(['title' => '']))->assertUnprocessable();
        }

        $this->postJson('/api/feedback', $this->complaint())->assertCreated();
    }

    public function test_every_attempt_counts_towards_the_wider_limit(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (range(1, 20) as $i) {
            $this->postJson('/api/feedback', $this->complaint(['title' => '']))->assertUnprocessable();
        }

        $this->postJson('/api/feedback', $this->complaint())->assertTooManyRequests();
    }

    public function test_trying_again_with_the_same_submission_id_saves_one_report(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $first = $this->postJson('/api/feedback', $this->complaint(['submissionId' => 'form-1']))->assertCreated();
        $this->postJson('/api/feedback', $this->complaint(['submissionId' => 'form-1']))
            ->assertOk()
            ->assertJsonPath('id', $first->json('id'))
            ->assertJsonPath('reference_number', $first->json('reference_number'));
        $this->assertDatabaseCount('feedback', 1);

        $this->postJson('/api/feedback', $this->complaint(['submissionId' => 'form-2']))->assertCreated();
        $this->actingAs(User::factory()->create())
            ->postJson('/api/feedback', $this->complaint(['submissionId' => 'form-1']))
            ->assertCreated();
        $this->assertDatabaseCount('feedback', 3);
    }

    public function test_feedback_is_not_saved_when_the_photo_write_fails(): void
    {
        $disk = Mockery::mock(Storage::fake('local'))->makePartial();
        $disk->shouldReceive('putFileAs')->once()->andReturnFalse();
        Storage::set('local', $disk);

        $this->actingAs(User::factory()->create());
        $this->assertPhotoFailureSavesNothing();
    }

    public function test_feedback_is_not_saved_when_the_photo_folder_is_unavailable(): void
    {
        $disk = Storage::fake('local');
        // A file with the folder's name makes storage throw an exception
        $disk->put('feedback_photos', 'not a folder');

        $this->actingAs(User::factory()->create());
        $this->assertPhotoFailureSavesNothing();

        $disk->delete('feedback_photos');
        $this->sendComplaintWithPhoto()->assertCreated();
        $this->assertDatabaseCount('feedback', 1);
        $this->assertDatabaseCount('supporting_photos', 1);
    }

    private function sendComplaintWithPhoto(): TestResponse
    {
        return $this->post('/api/feedback', $this->complaint([
            'submissionId' => 'form-1',
            'attachment' => UploadedFile::fake()->image('site.jpg'),
        ]), ['Accept' => 'application/json']);
    }

    private function assertPhotoFailureSavesNothing(): void
    {
        $this->sendComplaintWithPhoto()
            ->assertServiceUnavailable()
            ->assertJsonValidationErrors(['attachment' => 'We could not save your photo']);

        $this->assertDatabaseCount('feedback', 0);
        $this->assertDatabaseCount('supporting_photos', 0);
        $this->assertDatabaseCount('feedback_status_histories', 0);
    }

    public function test_pending_to_resolved_does_not_record_in_progress(): void
    {
        $user = User::factory()->create();
        $id = $this->actingAs($user)->postJson('/api/feedback', $this->complaint())->json('id');

        $this->actingAs(User::factory()->admin()->create())
            ->patchJson("/api/feedback/{$id}/status", ['status' => 'resolved'])->assertOk();

        $history = $this->actingAs($user)->getJson("/api/feedback/{$id}")->json('status_histories.*.to_status');
        $this->assertSame(['pending', 'resolved'], $history);
    }

    public function test_reply_without_a_status_change_keeps_the_status_date(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $id = $this->actingAs($user)->postJson('/api/feedback', $this->complaint())->json('id');
        $this->actingAs($admin)->patchJson("/api/feedback/{$id}/status", ['status' => 'in_progress']);
        $before = $this->getJson("/api/feedback/{$id}")->json('status_histories');

        $this->travel(2)->days();
        $this->postJson("/api/feedback/{$id}/responses", ['message' => 'We are still checking.', 'status' => 'in_progress'])
            ->assertCreated();

        $after = $this->actingAs($user)->getJson("/api/feedback/{$id}")->assertOk();
        $this->assertSame($before, $after->json('status_histories'));
        $this->assertNotSame(end($before)['changed_at'], $after->json('responses.0.created_at'));
    }

    #[DataProvider('badFilters')]
    public function test_bad_filters_return_a_validation_error(string $query, string $field): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->getJson("/api/feedback?{$query}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    }

    public static function badFilters(): array
    {
        return [
            'date is not a date' => ['date_from=abc', 'date_from'],
            'date does not exist' => ['date_to=2026-02-31', 'date_to'],
            'search is a list' => ['search[]=a', 'search'],
            'location is a list' => ['location[]=a', 'location'],
            'category is a list' => ['category[]=a', 'category'],
            'unknown status' => ['status=closed', 'status'],
        ];
    }

    public function test_bad_my_feedback_search_returns_a_validation_error(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson('/api/my-feedback?search[]=a')
            ->assertUnprocessable();
    }

    #[DataProvider('mySearches')]
    public function test_my_feedback_search_covers_every_visible_detail(string $search): void
    {
        $owner = User::factory()->businessOwner()->create();
        $details = [
            'title' => 'Entrance problem',
            'location' => 'Bayan Baru',
            'feedback_type' => 'business',
            'category' => 'Business Access',
            'complaint_category' => 'Night Light Disturbance',
            'business_name' => 'Kedai Emas',
            'disruption_type' => 'Customer Parking Space Loss',
        ];
        $mine = Feedback::factory()->for($owner)->create($details);
        Feedback::factory()->for($owner)->create();
        Feedback::factory()->create($details);

        $response = $this->actingAs($owner)->getJson('/api/my-feedback?'.http_build_query(['search' => $search]))->assertOk();

        $this->assertSame([$mine->id], $response->json('*.id'));
    }

    public static function mySearches(): array
    {
        return [
            'title' => ['entrance'],
            'location' => ['bayan'],
            'category' => ['business access'],
            'complaint category' => ['night light'],
            'business name' => ['kedai'],
            'disruption type' => ['parking'],
        ];
    }

    public function test_missing_feedback_uses_a_general_message(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach ([
            $this->getJson('/api/feedback/999'),
            $this->getJson('/api/feedback/999/responses'),
            $this->patchJson('/api/feedback/999/status', ['status' => 'resolved']),
            $this->postJson('/api/feedback/999/responses', ['message' => 'Hi']),
        ] as $response) {
            $response->assertNotFound()->assertJsonPath('message', 'Feedback record not found.');
        }
    }

    public function test_good_filters_still_work_together(): void
    {
        $match = Feedback::factory()->create(['location' => 'Komtar']);
        Feedback::factory()->create(['location' => 'Jelutong']);
        $today = now('Asia/Kuala_Lumpur')->format('Y-m-d');

        $this->actingAs(User::factory()->admin()->create())
            ->getJson("/api/feedback?location=Komtar&status=pending&date_from={$today}&date_to={$today}&search=&with_meta=1")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_very_long_admin_reply_returns_a_validation_error(): void
    {
        $feedback = Feedback::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->postJson("/api/feedback/{$feedback->id}/responses", ['message' => str_repeat('a', 5001)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message');
    }
}
