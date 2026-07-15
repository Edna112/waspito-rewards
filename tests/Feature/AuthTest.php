<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_known_email_issues_a_token(): void
    {
        $user = User::factory()->create(['email' => 'jane@example.com']);

        $response = $this->postJson('/api/login', ['email' => 'jane@example.com']);

        $response->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'points', 'current_badge']])
            ->assertJsonPath('user.id', $user->id);
    }

    public function test_login_with_unknown_email_is_rejected(): void
    {
        $response = $this->postJson('/api/login', ['email' => 'nobody@example.com']);

        $response->assertUnprocessable();
    }

    public function test_register_creates_a_user_and_issues_a_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'New User',
            'email' => 'new@example.com',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'points', 'current_badge']])
            ->assertJsonPath('user.name', 'New User')
            ->assertJsonPath('user.email', 'new@example.com')
            ->assertJsonPath('user.points', 0)
            ->assertJsonPath('user.current_badge', null);

        $this->assertDatabaseHas('users', ['name' => 'New User', 'email' => 'new@example.com']);
    }

    public function test_register_rejects_a_duplicate_email(): void
    {
        User::factory()->create(['email' => 'jane@example.com']);

        $response = $this->postJson('/api/register', [
            'name' => 'Another Jane',
            'email' => 'jane@example.com',
        ]);

        $response->assertUnprocessable();
    }

    public function test_register_requires_name_and_email(): void
    {
        $response = $this->postJson('/api/register', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email']);
    }

    public function test_authenticated_routes_reject_requests_without_a_token(): void
    {
        $response = $this->getJson('/api/comments');

        $response->assertUnauthorized();
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->create(['email' => 'jane@example.com']);
        $token = $this->postJson('/api/login', ['email' => 'jane@example.com'])->json('token');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/logout')
            ->assertNoContent();

        // Sanctum's RequestGuard caches the resolved user for the container's
        // lifetime, so without this the second call would still see the
        // pre-logout cached user even though the token row is now deleted.
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/comments')
            ->assertUnauthorized();
    }
}
