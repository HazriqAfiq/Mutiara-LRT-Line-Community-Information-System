<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    /** Clears the cached user so the next request reads its token again. */
    private function withFreshToken(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    public function test_admin_sees_all_accounts_without_passwords(): void
    {
        $admin = Sanctum::actingAs(User::factory()->admin()->create());
        $owner = User::factory()->businessOwner()->create();
        $suspended = User::factory()->suspended()->create();

        $this->getJson('/api/admin/users')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.email', $admin->email)
            ->assertJsonPath('data.1.communityType', 'Business Owner')
            ->assertJsonPath('data.1.id', $owner->id)
            ->assertJsonPath('data.2.id', $suspended->id)
            ->assertJsonPath('data.2.is_active', false)
            ->assertJsonMissingPath('data.0.password')
            ->assertJsonMissingPath('data.0.remember_token');
    }

    public function test_suspending_blocks_login_and_existing_tokens_until_reactivated(): void
    {
        $adminToken = User::factory()->admin()->create()->createToken('web')->plainTextToken;
        $user = User::factory()->create();
        $userToken = $user->createToken('web')->plainTextToken;
        $credentials = ['email' => $user->email, 'password' => 'password'];

        $this->withFreshToken($adminToken)
            ->patchJson("/api/admin/users/{$user->id}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->postJson('/api/login', $credentials)->assertForbidden();
        $this->withFreshToken($userToken)->getJson('/api/feedback')->assertUnauthorized();

        $this->withFreshToken($adminToken)
            ->patchJson("/api/admin/users/{$user->id}/status", ['is_active' => true])
            ->assertOk();

        $this->postJson('/api/login', $credentials)->assertOk();
    }

    public function test_role_change_gives_and_removes_admin_access(): void
    {
        $adminToken = User::factory()->admin()->create()->createToken('web')->plainTextToken;
        $user = User::factory()->create();
        $userToken = $user->createToken('web')->plainTextToken;

        $this->withFreshToken($userToken)->getJson('/api/admin/feedback')->assertForbidden();

        $this->withFreshToken($adminToken)
            ->patchJson("/api/admin/users/{$user->id}/role", ['role' => 'admin'])
            ->assertOk()
            ->assertJsonPath('data.role', 'admin');
        $this->withFreshToken($userToken)->getJson('/api/admin/feedback')->assertOk();

        $this->withFreshToken($adminToken)
            ->patchJson("/api/admin/users/{$user->id}/role", ['role' => 'user'])
            ->assertOk();
        $this->withFreshToken($userToken)->getJson('/api/admin/feedback')->assertForbidden();
    }

    public function test_deleting_an_account_removes_its_tokens_and_keeps_its_feedback(): void
    {
        $user = User::factory()->create();
        $user->createToken('web');
        $feedback = Feedback::factory()->for($user)->create();

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->deleteJson("/api/admin/users/{$user->id}")->assertNoContent();

        $this->assertModelMissing($user);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseHas('feedback', ['id' => $feedback->id, 'user_id' => null]);
        $this->getJson("/api/feedback/{$feedback->id}")->assertOk()->assertJsonPath('data.user', null);
        $this->deleteJson("/api/admin/users/{$user->id}")->assertNotFound();
    }

    public function test_admin_cannot_change_or_delete_own_account(): void
    {
        $admin = Sanctum::actingAs(User::factory()->admin()->create());

        $this->patchJson("/api/admin/users/{$admin->id}/status", ['is_active' => false])
            ->assertForbidden()
            ->assertJsonPath('message', 'You cannot suspend, delete or change the role of your own account.');
        $this->patchJson("/api/admin/users/{$admin->id}/role", ['role' => 'user'])->assertForbidden();
        $this->deleteJson("/api/admin/users/{$admin->id}")->assertForbidden();

        $admin->refresh();
        $this->assertTrue($admin->is_active);
        $this->assertTrue($admin->isAdmin());
    }

    public function test_only_admins_can_manage_accounts(): void
    {
        $target = User::factory()->create();
        $requests = [
            ['GET', '/api/admin/users', []],
            ['PATCH', "/api/admin/users/{$target->id}/status", ['is_active' => false]],
            ['PATCH', "/api/admin/users/{$target->id}/role", ['role' => 'admin']],
            ['DELETE', "/api/admin/users/{$target->id}", []],
        ];

        foreach ($requests as [$method, $url, $data]) {
            $this->json($method, $url, $data)->assertUnauthorized();
        }

        Sanctum::actingAs(User::factory()->create());
        foreach ($requests as [$method, $url, $data]) {
            $this->json($method, $url, $data)->assertForbidden();
        }

        // A user cannot promote their own account either.
        Sanctum::actingAs($target);
        $this->patchJson("/api/admin/users/{$target->id}/role", ['role' => 'admin'])->assertForbidden();

        $target->refresh();
        $this->assertSame('user', $target->role);
        $this->assertTrue($target->is_active);
    }

    public function test_status_and_role_values_are_validated(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $user = User::factory()->create();

        $this->patchJson("/api/admin/users/{$user->id}/status", [])->assertJsonValidationErrorFor('is_active');
        $this->patchJson("/api/admin/users/{$user->id}/status", ['is_active' => 'later'])->assertUnprocessable();
        $this->patchJson("/api/admin/users/{$user->id}/role", ['role' => 'owner'])->assertJsonValidationErrorFor('role');
    }
}
