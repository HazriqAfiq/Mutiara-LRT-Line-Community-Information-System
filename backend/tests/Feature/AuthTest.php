<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function registration(array $overrides = []): array
    {
        return [
            'name' => 'Aina Test',
            'email' => 'aina@example.com',
            'phone' => '012-3456789',
            'communityType' => 'Resident',
            'password' => 'Secret123',
            ...$overrides,
        ];
    }

    /** Clears the cached user so the next request reads its token again. */
    private function withFreshToken(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    public function test_register_creates_a_user_with_a_hashed_password(): void
    {
        foreach (User::COMMUNITY_TYPES as $i => $type) {
            $this->postJson('/api/register', $this->registration(['email' => "u$i@example.com", 'communityType' => $type]))
                ->assertCreated()
                ->assertJsonPath('data.role', 'user')
                ->assertJsonPath('data.communityType', $type)
                ->assertJsonPath('data.is_active', true)
                ->assertJsonMissingPath('data.password');
        }

        $password = User::first()->password;
        $this->assertNotSame('Secret123', $password);
        $this->assertTrue(Hash::check('Secret123', $password));
    }

    public function test_register_never_creates_an_admin(): void
    {
        $this->postJson('/api/register', $this->registration([
            'email' => 'admin.new@example.com',
            'role' => 'admin',
            'is_active' => false,
        ]))->assertCreated();

        $user = User::sole();
        $this->assertSame('user', $user->role);
        $this->assertTrue($user->is_active);
    }

    #[DataProvider('invalidRegistrations')]
    public function test_register_validates_input(string $field, mixed $value): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/register', $this->registration([$field => $value]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    }

    public static function invalidRegistrations(): array
    {
        return [
            'no name' => ['name', ''],
            'bad email' => ['email', 'not-an-email'],
            'email already used' => ['email', 'Taken@Example.com'],
            'bad phone' => ['phone', 'abc'],
            'unknown community type' => ['communityType', 'Admin'],
            'short password' => ['password', '12345'],
        ];
    }

    public function test_seeded_accounts_can_log_in(): void
    {
        $this->seed(UserSeeder::class);

        foreach ([
            ['admin@demo.test', 'admin', null],
            ['siti@demo.test', 'user', 'Resident'],
            ['user@demo.test', 'user', 'Business Owner'],
        ] as [$email, $role, $type]) {
            $token = $this->postJson('/api/login', ['email' => $email, 'password' => 'Demo12345!'])
                ->assertOk()
                ->assertJsonPath('data.role', $role)
                ->assertJsonPath('data.communityType', $type)
                ->json('token');

            $this->withFreshToken($token)->getJson('/api/user')->assertOk()->assertJsonPath('data.email', $email);
        }
    }

    public function test_wrong_password_and_old_demo_shortcuts_are_rejected(): void
    {
        $this->seed(UserSeeder::class);

        foreach (['admin@demo.test', 'user@demo.test', 'nobody@demo.test'] as $email) {
            foreach (['admin', 'admin123', 'demo1234', 'password123'] as $password) {
                $this->postJson('/api/login', compact('email', 'password'))
                    ->assertUnauthorized()
                    ->assertJsonPath('message', 'Incorrect email or password.');
            }
        }
    }

    public function test_suspended_user_cannot_log_in(): void
    {
        $user = User::factory()->suspended()->create();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonMissingPath('token');
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnauthorized();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_existing_token_stops_working_after_suspension(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('web')->plainTextToken;
        $this->withFreshToken($token)->getJson('/api/user')->assertOk();

        $user->forceFill(['is_active' => false])->save();

        $this->withFreshToken($token)->getJson('/api/user')->assertUnauthorized();
        $this->withFreshToken($token)->getJson('/api/feedback')->assertUnauthorized();
    }

    public function test_logout_deletes_only_the_current_token(): void
    {
        $user = User::factory()->create();
        $current = $user->createToken('web')->plainTextToken;
        $other = $user->createToken('web')->plainTextToken;

        $this->withFreshToken($current)->postJson('/api/logout')->assertNoContent();

        $this->withFreshToken($current)->getJson('/api/user')->assertUnauthorized();
        $this->withFreshToken($other)->getJson('/api/user')->assertOk();
    }

    public function test_user_can_update_own_name_and_phone_only(): void
    {
        $user = User::factory()->create(['email' => 'old@example.com', 'community_type' => 'Resident']);
        $other = User::factory()->create(['name' => 'Other User']);
        $token = $user->createToken('web')->plainTextToken;

        $this->withFreshToken($token)->putJson('/api/user', [
            'name' => 'New Name',
            'phone' => '019-8765432',
            'email' => 'new@example.com',
            'role' => 'admin',
            'is_active' => false,
            'community_type' => 'Business Owner',
            'id' => $other->id,
        ])->assertOk()->assertJsonPath('data.name', 'New Name')->assertJsonPath('data.phone', '019-8765432');

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame('old@example.com', $user->email);
        $this->assertSame('user', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertSame('Resident', $user->community_type);
        $this->assertSame('Other User', $other->refresh()->name);
    }

    public function test_profile_update_is_validated_and_needs_login(): void
    {
        $this->putJson('/api/user', ['name' => 'New Name', 'phone' => '019-8765432'])->assertUnauthorized();

        $token = User::factory()->create()->createToken('web')->plainTextToken;
        $this->withFreshToken($token)->putJson('/api/user', ['name' => 'A', 'phone' => 'abc'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'phone']);
    }
}
