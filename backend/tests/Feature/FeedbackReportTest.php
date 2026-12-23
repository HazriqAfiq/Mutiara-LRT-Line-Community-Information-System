<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FeedbackReportTest extends TestCase
{
    use RefreshDatabase;

    private const REPORT = ['title' => 'December report', 'notes' => 'Monthly summary.'];

    public function test_report_saves_the_counts_at_that_time(): void
    {
        $admin = Sanctum::actingAs(User::factory()->admin()->create());
        Feedback::factory()->create();
        Feedback::factory()->create(['status' => 'in_progress']);
        Feedback::factory()->create([
            'status' => 'resolved',
            'feedback_type' => 'business',
            'category' => 'Business Access',
        ]);

        // Counts sent by the browser are ignored.
        $id = $this->postJson('/api/admin/reports', [...self::REPORT, 'total_feedback' => 99])
            ->assertCreated()
            ->assertJsonPath('data.reportId', 'REP-0001')
            ->assertJsonPath('data.generatedBy', $admin->name)
            ->assertJsonPath('data.totalFeedback', 3)
            ->assertJsonPath('data.pendingFeedback', 1)
            ->assertJsonPath('data.inProgressFeedback', 1)
            ->assertJsonPath('data.resolvedFeedback', 1)
            ->assertJsonPath('data.resolutionRate', 33)
            ->assertJsonPath('data.businessFeedbackCount', 1)
            ->assertJsonPath('data.residentComplaintCount', 2)
            ->assertJsonPath('data.categoryCounts', ['Construction Noise' => 2, 'Business Access' => 1])
            ->json('data.id');

        Feedback::factory()->create();

        $this->getJson("/api/admin/reports/$id")->assertOk()->assertJsonPath('data.totalFeedback', 3);
        $this->getJson('/api/admin/reports')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_report_works_without_any_feedback(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/admin/reports', self::REPORT)
            ->assertCreated()
            ->assertJsonPath('data.totalFeedback', 0)
            ->assertJsonPath('data.resolutionRate', 0);
    }

    public function test_only_admins_can_use_reports(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $id = $this->postJson('/api/admin/reports', self::REPORT)->json('data.id');
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/admin/reports')->assertUnauthorized();
        $this->postJson('/api/admin/reports', self::REPORT)->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/admin/reports')->assertForbidden();
        $this->getJson("/api/admin/reports/$id")->assertForbidden();
        $this->postJson('/api/admin/reports', self::REPORT)->assertForbidden();
        $this->assertDatabaseCount('feedback_reports', 1);
    }
}
