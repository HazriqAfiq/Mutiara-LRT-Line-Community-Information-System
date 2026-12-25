<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndUserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function seedRoles(): array
    {
        $adminRole = Role::firstOrCreate(
            ['slug' => 'admin'],
            ['name' => 'Administrator', 'description' => 'Admin role']
        );
        $userRole = Role::firstOrCreate(
            ['slug' => 'user'],
            ['name' => 'Community User', 'description' => 'User role']
        );

        return [$adminRole, $userRole];
    }

    public function test_registration_enforces_user_role_rejects_duplicate_and_allows_login(): void
    {
        $this->seedRoles();

        $response = $this->postJson('/api/register', [
            'name' => 'Admin Wannabe',
            'email' => 'admin-wannabe@example.test',
            'phone' => '0123456789',
            'communityType' => 'Commuter',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
            'role' => 'admin',
            'role_id' => 1,
        ]);

        $response->assertCreated()
            ->assertJsonPath('email', 'admin-wannabe@example.test')
            ->assertJsonPath('role', 'user')
            ->assertJsonPath('communityType', 'Commuter');

        // Duplicate email must fail with 422
        $dup = $this->postJson('/api/register', [
            'name' => 'Duplicate User',
            'email' => 'admin-wannabe@example.test',
            'phone' => '0123456789',
            'communityType' => 'Resident',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ]);
        $dup->assertStatus(422)->assertJsonValidationErrors(['email']);

        // Guest probe returns 401 cleanly
        $this->getJson('/api/user')->assertUnauthorized();

        // Login succeeds and sets session
        $login = $this->postJson('/api/login', [
            'email' => 'admin-wannabe@example.test',
            'password' => 'Secret123!',
        ]);
        $login->assertOk()->assertJsonPath('role', 'user');

        $this->getJson('/api/user')->assertOk()->assertJsonPath('email', 'admin-wannabe@example.test');

        $this->postJson('/api/logout')->assertOk();
    }

    public function test_inactive_accounts_are_blocked_on_login_and_existing_sessions(): void
    {
        [$adminRole, $userRole] = $this->seedRoles();

        $inactive = User::create([
            'name' => 'Suspended Citizen',
            'email' => 'suspended@example.test',
            'password' => Hash::make('Pass12345!'),
            'role_id' => $userRole->id,
            'community_type' => 'Resident',
            'phone' => '0111222333',
            'is_active' => false,
        ]);

        $this->postJson('/api/login', [
            'email' => $inactive->email,
            'password' => 'Pass12345!',
        ])->assertStatus(403);

        // Existing session deactivated mid-flight must be blocked immediately
        $activeUser = User::create([
            'name' => 'Active User',
            'email' => 'active@example.test',
            'password' => Hash::make('Pass12345!'),
            'role_id' => $userRole->id,
            'community_type' => 'Resident',
            'phone' => '0111222444',
            'is_active' => true,
        ]);

        $this->actingAs($activeUser)->getJson('/api/user')->assertOk();

        $activeUser->update(['is_active' => false]);

        $this->actingAs($activeUser)->getJson('/api/my-feedback')->assertStatus(403);

        // Non-admin denied admin user directory
        $activeUser->update(['is_active' => true]);
        $this->actingAs($activeUser)->getJson('/api/users')->assertStatus(403);

        // At least one admin exists check stays clear
        $this->assertNotNull($adminRole->id);
    }

    public function test_admin_guards_self_lockout_last_admin_and_preserves_deleted_user_feedback(): void
    {
        [$adminRole, $userRole] = $this->seedRoles();

        $onlyAdmin = User::create([
            'name' => 'Primary Admin',
            'email' => 'primary-admin@example.test',
            'password' => Hash::make('AdminPass123!'),
            'role_id' => $adminRole->id,
            'community_type' => null,
            'phone' => '0191112222',
            'is_active' => true,
        ]);

        $citizen = User::create([
            'name' => 'Citizen Reporter',
            'email' => 'reporter@example.test',
            'password' => Hash::make('UserPass123!'),
            'role_id' => $userRole->id,
            'community_type' => 'Resident',
            'phone' => '0193334444',
            'is_active' => true,
        ]);

        $ticket = Feedback::create([
            'reference_number' => 'FB-0999',
            'user_id' => $citizen->id,
            'title' => 'Preserved Feedback History Test',
            'category' => 'Construction Noise',
            'feedback_type' => 'complaint',
            'complaint_category' => 'Construction Noise',
            'location' => 'Jelutong Station',
            'description' => 'Extended piling hours beyond permitted evening schedule.',
            'status' => 'pending',
        ]);

        // Prevent self-deactivation, self-demotion, self-delete
        $this->actingAs($onlyAdmin)
            ->putJson("/api/users/{$onlyAdmin->id}", ['is_active' => false])
            ->assertStatus(422);

        $this->actingAs($onlyAdmin)
            ->patchJson("/api/users/{$onlyAdmin->id}/role", ['role' => 'user'])
            ->assertStatus(422);

        $this->actingAs($onlyAdmin)
            ->deleteJson("/api/users/{$onlyAdmin->id}")
            ->assertStatus(422);

        // Deleting citizen preserves feedback row with null user_id
        $this->actingAs($onlyAdmin)
            ->deleteJson("/api/users/{$citizen->id}")
            ->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $citizen->id]);
        $this->assertDatabaseHas('feedback', [
            'id' => $ticket->id,
            'user_id' => null,
            'reference_number' => 'FB-0999',
        ]);
    }
}
